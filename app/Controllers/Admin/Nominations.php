<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\NominationDocumentModel;
use App\Models\NominationModel;
use App\Models\NominationSettingsModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class Nominations extends BaseController
{
    public function index(): string
    {
        $nominationModel = new NominationModel();
        $submittedDates  = $nominationModel
            ->select('created_at')
            ->where('created_at IS NOT NULL', null, false)
            ->findAll();
        $periods = [];

        foreach ($submittedDates as $submittedDate) {
            $year = (int) substr((string) $submittedDate['created_at'], 0, 4);
            if ($year > 0) {
                $periods[$year] = $year;
            }
        }

        krsort($periods);
        $periods        = array_values($periods);
        $requestedYear  = (int) $this->request->getGet('period');
        $selectedPeriod = in_array($requestedYear, $periods, true)
            ? $requestedYear
            : ($periods[0] ?? null);
        $nominations = [];

        if ($selectedPeriod !== null) {
            $nominations = $nominationModel
                ->select('id, category, rejected, solution_name, nominee_first_name, nominee_last_name, nominee_title, nominee_organization, nominee_country, nominator_first_name, nominator_last_name, created_at')
                ->where('created_at >=', $selectedPeriod . '-01-01 00:00:00')
                ->where('created_at <', ($selectedPeriod + 1) . '-01-01 00:00:00')
                ->orderBy('created_at', 'DESC')
                ->findAll();

            $documentCounts = $this->documentCounts(array_column($nominations, 'id'));
            foreach ($nominations as &$nomination) {
                $nomination['category_label'] = $nomination['category'] ? ucfirst($nomination['category']) : null;
                $nomination['document_count'] = $documentCounts[(int) $nomination['id']] ?? 0;
            }
            unset($nomination);
        }

        $settingsModel = new NominationSettingsModel();
        $settings = $settingsModel->current();
        $currentCount = 0;
        if ($settings['starts_on'] !== null && $settings['ends_on'] !== null) {
            $currentCount = (new NominationModel())
                ->where('created_at >=', $settings['starts_on'] . ' 00:00:00')
                ->where('created_at <=', $settings['ends_on'] . ' 23:59:59')
                ->countAllResults();
        }

        return service('twig')->render('admin/nominations/index.html.twig', [
            'settings' => $settings,
            'periodOpen' => $settingsModel->isOpen($settings),
            'currentCount' => $currentCount,
            'totalCount' => (new NominationModel())->countAllResults(),
            'periods'        => $periods,
            'selectedPeriod' => $selectedPeriod,
            'nominations'    => $nominations,
            'success'        => session()->getFlashdata('success'),
            'error'          => session()->getFlashdata('error'),
        ]);
    }

    public function show(int $nominationId): string
    {
        $nomination = $this->findNomination($nominationId);

        $nomination['category_label'] = $nomination['category'] ? ucfirst($nomination['category']) : null;
        $documents = (new NominationDocumentModel())
            ->where('nomination_id', $nominationId)
            ->orderBy('id', 'ASC')
            ->findAll();

        foreach ($documents as &$document) {
            $document['size_label'] = $this->formatFileSize((int) $document['size_bytes']);
        }
        unset($document);

        return service('twig')->render('admin/nominations/show.html.twig', [
            'nomination' => $nomination,
            'documents'  => $documents,
            'canManageNominations' => auth()->user()?->inGroup('admin', 'superadmin') ?? false,
            'success'    => session()->getFlashdata('success'),
            'error'      => session()->getFlashdata('error'),
        ]);
    }

    public function reject(int $nominationId): RedirectResponse
    {
        $nomination = $this->findNomination($nominationId);
        $redirect = redirect()->to(site_url('admin/nominations/' . $nominationId));

        try {
            if (! $nomination['rejected'] && ! (new NominationModel())->update($nominationId, ['rejected' => true])) {
                throw new RuntimeException('Nomination status update failed.');
            }
        } catch (Throwable) {
            log_message('error', 'Could not reject nomination {id}.', ['id' => $nominationId]);

            return $redirect->with('error', 'The nomination could not be marked as rejected. Please try again.');
        }

        return $redirect->with('success', 'The nomination was marked as rejected.');
    }

    public function confirmDelete(int $nominationId): string
    {
        return service('twig')->render('admin/nominations/delete.html.twig', [
            'nomination' => $this->findNomination($nominationId),
        ]);
    }

    public function delete(int $nominationId): RedirectResponse
    {
        $nomination = $this->findNomination($nominationId);
        $detailUrl = site_url('admin/nominations/' . $nominationId);
        $period = substr((string) $nomination['created_at'], 0, 4);
        $listUrl = site_url('admin/nominations' . ($period !== '' ? '?period=' . $period : ''));
        $directory = WRITEPATH . 'uploads/nominations/' . $nominationId;
        $stagedDirectory = $directory . '-deleting';
        $uploadsMoved = false;
        $db = db_connect();

        try {
            if (! $db->transBegin()) {
                throw new RuntimeException('Could not start the nomination deletion transaction.');
            }

            // Deleting the parent row first prevents concurrent requests from moving the same uploads.
            if (! (new NominationModel())->delete($nominationId)) {
                throw new RuntimeException('Nomination deletion failed.');
            }
            if ($db->affectedRows() === 0) {
                $db->transRollback();

                return redirect()->to($listUrl)->with('success', 'The nomination was deleted.');
            }
            if (! (new NominationDocumentModel())->where('nomination_id', $nominationId)->delete()) {
                throw new RuntimeException('Nomination document deletion failed.');
            }

            // Keep the uploads available for rollback until the database deletion is committed.
            if (is_dir($directory)) {
                if (file_exists($stagedDirectory) || ! @rename($directory, $stagedDirectory)) {
                    throw new RuntimeException('Could not move the nomination uploads.');
                }
                $uploadsMoved = true;
            }
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Could not commit the nomination deletion.');
            }
        } catch (Throwable) {
            if ($uploadsMoved && ! @rename($stagedDirectory, $directory)) {
                log_message('error', 'Could not restore uploads for nomination {id}.', ['id' => $nominationId]);
            }
            $db->transRollback();
            log_message('error', 'Could not delete nomination {id}.', ['id' => $nominationId]);

            return redirect()->to($detailUrl)->with('error', 'The nomination could not be deleted. Please try again.');
        }

        $redirect = redirect()->to($listUrl);
        if (is_dir($stagedDirectory)) {
            helper('filesystem');
            if (! delete_files($stagedDirectory, true, false, true) || ! @rmdir($stagedDirectory)) {
                log_message('error', 'Could not remove uploads for deleted nomination {id}.', ['id' => $nominationId]);

                return $redirect->with('error', 'The nomination was deleted, but some uploaded files could not be removed.');
            }
        }

        return $redirect->with('success', 'The nomination was deleted.');
    }

    public function download(int $nominationId, int $documentId): ResponseInterface
    {
        $document = (new NominationDocumentModel())
            ->where('id', $documentId)
            ->where('nomination_id', $nominationId)
            ->first();

        if ($document === null || basename((string) $document['stored_name']) !== $document['stored_name']) {
            throw PageNotFoundException::forPageNotFound();
        }

        $path = WRITEPATH . 'uploads/nominations/' . $nominationId . '/' . $document['stored_name'];
        if (! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->download($path, null)
            ->setFileName((string) $document['original_name']);
    }

    private function findNomination(int $nominationId): array
    {
        $nomination = (new NominationModel())->find($nominationId);
        if ($nomination === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $nomination;
    }

    /**
     * @param list<int|string> $nominationIds
     *
     * @return array<int, int>
     */
    private function documentCounts(array $nominationIds): array
    {
        if ($nominationIds === []) {
            return [];
        }

        $rows = (new NominationDocumentModel())
            ->select('nomination_id, COUNT(*) AS document_count')
            ->whereIn('nomination_id', $nominationIds)
            ->groupBy('nomination_id')
            ->findAll();
        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row['nomination_id']] = (int) $row['document_count'];
        }

        return $counts;
    }

    private function formatFileSize(int $bytes): string
    {
        return $bytes >= 1024 * 1024
            ? number_format($bytes / (1024 * 1024), 1) . ' MB'
            : number_format(max($bytes / 1024, 0.1), 1) . ' KB';
    }
}

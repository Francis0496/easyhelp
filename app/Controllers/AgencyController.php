<?php
declare(strict_types=1);

namespace EasyHelp\Controllers;

use EasyHelp\Core\{Csrf, Request, Response, Session, Url, View};
use EasyHelp\Services\{AgencyVerificationService, AuthService};
use EasyHelp\Validators\AgencyVerificationValidator;
use Throwable;

final class AgencyController
{
    /**
     * Agency verification portal with specialized Immigration and Police desks.
     */
    public function index(): string
    {
        $user = AuthService::user();
        $service = new AgencyVerificationService();
        $agencies = $service->agencies($user['scopes']['government_agencies']);
        $isAdmin = AuthService::can('users.create') || AuthService::can('institutions.manage');

        // Determine workflow accessibility
        $canImmigration = $isAdmin;
        $canPolice = $isAdmin;
        foreach ($agencies as $agency) {
            $code = strtoupper((string) ($agency['code'] ?? ''));
            $purpose = strtolower((string) ($agency['verification_purpose'] ?? ''));
            if ($code === 'EH-AGENCY-IMM' || str_contains($purpose, 'immigration') || str_contains($purpose, 'passport')) {
                $canImmigration = true;
            }
            if ($code === 'EH-AGENCY-SLP' || str_contains($purpose, 'police') || str_contains($purpose, 'investigation')) {
                $canPolice = true;
            }
        }

        $activeTab = (string) Session::get('agency_active_tab', 'certificate');
        if ($activeTab === 'certificate' && !$isAdmin && count($agencies) === 1) {
            if ($canImmigration && !$canPolice && ($agencies[0]['code'] ?? '') === 'EH-AGENCY-IMM') {
                $activeTab = 'immigration';
            } elseif ($canPolice && !$canImmigration && ($agencies[0]['code'] ?? '') === 'EH-AGENCY-SLP') {
                $activeTab = 'police';
            }
        }

        return View::render('agency/index', [
            'title' => 'Agency verification',
            'agencies' => $agencies,
            'can_immigration' => $canImmigration,
            'can_police' => $canPolice,
            'active_tab' => $activeTab,
            'history' => $service->history((int) $user['user_id'], $user['scopes']['government_agencies'], AuthService::can('agencies.history')),
            'csrf' => Csrf::token(),
            'errors' => Session::get('agency_errors', []),
            'result' => Session::get('agency_result'),
        ], 'layouts/app');
    }

    /**
     * Handle verification dispatch for certificate, immigration, and police inquiries.
     */
    public function verify(Request $request): void
    {
        if (!Csrf::verify($request->input('_token'))) {
            Response::html(View::render('errors/419', ['title' => 'Request expired'], 'layouts/app'), 419);
            return;
        }

        $data = $_POST;
        $vtype = strtoupper(trim((string) ($request->input('verification_type') ?: 'CERTIFICATE')));
        $tab = match ($vtype) {
            'IMMIGRATION_LINEAGE', 'IMMIGRATION_AGE' => 'immigration',
            'POLICE_DECEASED', 'POLICE_AGE' => 'police',
            default => 'certificate',
        };
        Session::put('agency_active_tab', $tab);

        // Validation dispatch
        $errors = match ($vtype) {
            'IMMIGRATION_LINEAGE' => AgencyVerificationValidator::validateImmigrationLineage($data),
            'IMMIGRATION_AGE' => AgencyVerificationValidator::validateImmigrationAge($data),
            'POLICE_DECEASED' => AgencyVerificationValidator::validatePoliceDeceased($data),
            'POLICE_AGE' => AgencyVerificationValidator::validatePoliceAge($data),
            default => AgencyVerificationValidator::validate($data),
        };

        if ($errors) {
            Session::put('agency_errors', $errors);
            Session::put('agency_result', null);
            Response::redirect(Url::to('/agency'));
            return;
        }

        try {
            $user = AuthService::user();
            $service = new AgencyVerificationService();
            $userId = (int) $user['user_id'];
            $agencyScope = $user['scopes']['government_agencies'];
            $ip = $request->ipAddress();
            $agent = $request->userAgent();

            $result = match ($vtype) {
                'IMMIGRATION_LINEAGE' => $service->verifyImmigrationLineage($data, $userId, $agencyScope, $ip, $agent),
                'IMMIGRATION_AGE' => $service->verifyImmigrationAge($data, $userId, $agencyScope, $ip, $agent),
                'POLICE_DECEASED' => $service->verifyPoliceDeceasedStatus($data, $userId, $agencyScope, $ip, $agent),
                'POLICE_AGE' => $service->verifyPoliceAgeConfirmation($data, $userId, $agencyScope, $ip, $agent),
                default => $service->verifyCertificate($data, $userId, $agencyScope, $ip, $agent),
            };

            Session::put('agency_errors', []);
            Session::put('agency_result', $result);
        } catch (Throwable $exception) {
            Session::put('agency_errors', [$exception->getMessage()]);
            Session::put('agency_result', null);
        }

        Response::redirect(Url::to('/agency'));
    }
}

<?php

namespace App\Services;

use App\Models\Auth\FifoConfirmation;
use App\Services\Helper\GetLoginService;
use Illuminate\Support\Facades\DB;

class AuthorizationService
{
    public function hasAuthority(string $userId, string $moduleId = 'FZA0155I3'): bool
    {
        return DB::table('SpecialAuthorization')
            ->where('UserID', $userId)
            ->where('ProgramID', $moduleId)
            ->exists();
    }

    public function authorize(
        string $userId,
        string $password,
        string $moduleId,
        int|string $ppf,
        string $remark = ''
    ): array {

        $login = app(GetLoginService::class)->checkLoginTime($userId);

        if (!$login['success']) {
            return $login;
        }

        $employee = DB::table('社員')
            ->join('PASWORD', '社員.社員CD', '=', 'PASWORD.社員CD')
            ->where('社員.社員CD', $userId)
            ->where('PASWORD.PASSWORD', $password)
            ->select('社員.社員CD', '社員.名前')
            ->first();

        if (!$employee) {
            return [
                'success' => false,
                'message' => 'Invalid Username and Password combination!',
            ];
        }

        if (!$this->hasAuthority($userId, $moduleId)) {
            return [
                'success' => false,
                'message' => "Sorry! You're not authorize!",
            ];
        }

        FifoConfirmation::updateOrCreate(
            [
                'PPFNo'   => $ppf,
                'Process' => 'VI',
            ],
            [
                'Confirmed_by'   => $employee->社員CD,
                'confirmed_date' => now(),
                'Remark'         => $remark,
            ]
        );

        return [
            'success'  => true,
            'employee' => $employee,
        ];
    }
}

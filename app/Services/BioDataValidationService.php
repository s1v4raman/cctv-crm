<?php

namespace App\Services;

use App\Models\EmployeeSalary;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Validation\ValidationException;

class BioDataValidationService
{
    /**
     * Validate format rules (12-digit Aadhaar, 10-char PAN, @gmail.com email, 10-digit mobile)
     * and enforce cross-table uniqueness for Employee & Worker Bio Data.
     *
     * @param array<string, mixed> $data
     * @param string $nameField 'employee_name' or 'name'
     * @param string $mobileField 'mobile_number' or 'phone'
     * @param int|null $excludeUserId
     * @param int|null $excludeWorkerId
     * @return array<string, mixed> Normalized data
     * @throws ValidationException
     */
    public static function validateAndNormalize(
        array $data,
        string $nameField,
        string $mobileField,
        ?int $excludeUserId = null,
        ?int $excludeWorkerId = null
    ): array {
        $errors = [];

        $name = trim((string) ($data[$nameField] ?? ''));
        $empCode = trim((string) ($data['employee_code'] ?? ''));
        $mobile = preg_replace('/\D+/', '', (string) ($data[$mobileField] ?? ''));
        $aadhaar = preg_replace('/\s+/', '', (string) ($data['aadhaar_number'] ?? ''));
        $pan = strtoupper(trim((string) ($data['pan_number'] ?? '')));
        $bankAcc = trim((string) ($data['bank_account_number'] ?? ''));
        $ifsc = strtoupper(trim((string) ($data['bank_ifsc'] ?? '')));
        $email = strtolower(trim((string) ($data['email'] ?? '')));

        // 1. Format rules
        if ($aadhaar !== '' && !preg_match('/^\d{12}$/', $aadhaar)) {
            $errors['aadhaar_number'] = 'Aadhaar No must be exactly 12 numeric digits.';
        }

        if ($pan !== '' && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) {
            $errors['pan_number'] = 'PAN No must be 10 characters (e.g. ABCDE1234F).';
        }

        if ($email !== '' && !preg_match('/^[A-Za-z0-9._%+-]+@gmail\.com$/i', $email)) {
            $errors['email'] = 'Email ID must be a valid @gmail.com address.';
        }

        if ($mobile !== '' && !preg_match('/^\d{10}$/', $mobile)) {
            $errors[$mobileField] = 'Mobile Number must be exactly 10 numeric digits.';
        }

        // 2. Duplicate checks across Users, EmployeeSalary, and Workers
        if ($name !== '') {
            $dupUser = User::whereIn('role', ['admin', 'staff', 'technician'])
                ->whereRaw('LOWER(name) = ?', [strtolower($name)])
                ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
                ->exists();
            $dupWorker = Worker::whereRaw('LOWER(name) = ?', [strtolower($name)])
                ->when($excludeWorkerId, fn ($q) => $q->where('id', '!=', $excludeWorkerId))
                ->exists();
            if ($dupUser || $dupWorker) {
                $errors[$nameField] = 'This Name is already registered. Duplicate entry is not allowed.';
            }
        }

        if ($empCode !== '') {
            $dupEmpCode = EmployeeSalary::whereRaw('LOWER(employee_code) = ?', [strtolower($empCode)])
                ->when($excludeUserId, fn ($q) => $q->where('user_id', '!=', $excludeUserId))
                ->exists();
            $dupWrkCode = Worker::whereRaw('LOWER(employee_code) = ?', [strtolower($empCode)])
                ->when($excludeWorkerId, fn ($q) => $q->where('id', '!=', $excludeWorkerId))
                ->exists();
            if ($dupEmpCode || $dupWrkCode) {
                $errors['employee_code'] = 'This Employee ID is already used. Duplicate entry is not allowed.';
            }
        }

        if ($mobile !== '' && !isset($errors[$mobileField])) {
            $dupEmpMob = EmployeeSalary::where('mobile_number', $mobile)
                ->when($excludeUserId, fn ($q) => $q->where('user_id', '!=', $excludeUserId))
                ->exists();
            $dupWrkMob = Worker::where('phone', $mobile)
                ->when($excludeWorkerId, fn ($q) => $q->where('id', '!=', $excludeWorkerId))
                ->exists();
            if ($dupEmpMob || $dupWrkMob) {
                $errors[$mobileField] = 'This Mobile Number is already registered. Duplicate entry is not allowed.';
            }
        }

        if ($aadhaar !== '' && !isset($errors['aadhaar_number'])) {
            $dupEmpAadhaar = EmployeeSalary::where('aadhaar_number', $aadhaar)
                ->when($excludeUserId, fn ($q) => $q->where('user_id', '!=', $excludeUserId))
                ->exists();
            $dupWrkAadhaar = Worker::where('aadhaar_number', $aadhaar)
                ->when($excludeWorkerId, fn ($q) => $q->where('id', '!=', $excludeWorkerId))
                ->exists();
            if ($dupEmpAadhaar || $dupWrkAadhaar) {
                $errors['aadhaar_number'] = 'This Aadhaar No is already registered. Duplicate entry is not allowed.';
            }
        }

        if ($pan !== '' && !isset($errors['pan_number'])) {
            $dupEmpPan = EmployeeSalary::whereRaw('LOWER(pan_number) = ?', [strtolower($pan)])
                ->when($excludeUserId, fn ($q) => $q->where('user_id', '!=', $excludeUserId))
                ->exists();
            $dupWrkPan = Worker::whereRaw('LOWER(pan_number) = ?', [strtolower($pan)])
                ->when($excludeWorkerId, fn ($q) => $q->where('id', '!=', $excludeWorkerId))
                ->exists();
            if ($dupEmpPan || $dupWrkPan) {
                $errors['pan_number'] = 'This PAN No is already registered. Duplicate entry is not allowed.';
            }
        }

        if ($bankAcc !== '') {
            $dupEmpBank = EmployeeSalary::where('bank_account_number', $bankAcc)
                ->when($excludeUserId, fn ($q) => $q->where('user_id', '!=', $excludeUserId))
                ->exists();
            $dupWrkBank = Worker::where('bank_account_number', $bankAcc)
                ->when($excludeWorkerId, fn ($q) => $q->where('id', '!=', $excludeWorkerId))
                ->exists();
            if ($dupEmpBank || $dupWrkBank) {
                $errors['bank_account_number'] = 'This Bank Account No is already registered. Duplicate entry is not allowed.';
            }
        }

        if ($ifsc !== '') {
            $dupEmpIfsc = EmployeeSalary::whereRaw('LOWER(bank_ifsc) = ?', [strtolower($ifsc)])
                ->when($excludeUserId, fn ($q) => $q->where('user_id', '!=', $excludeUserId))
                ->exists();
            $dupWrkIfsc = Worker::whereRaw('LOWER(bank_ifsc) = ?', [strtolower($ifsc)])
                ->when($excludeWorkerId, fn ($q) => $q->where('id', '!=', $excludeWorkerId))
                ->exists();
            if ($dupEmpIfsc || $dupWrkIfsc) {
                $errors['bank_ifsc'] = 'This IFSC Code is already registered. Duplicate entry is not allowed.';
            }
        }

        if ($email !== '' && !isset($errors['email'])) {
            $dupUserEmail = User::whereRaw('LOWER(email) = ?', [$email])
                ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
                ->exists();
            $dupEmpEmail = EmployeeSalary::whereRaw('LOWER(email) = ?', [$email])
                ->when($excludeUserId, fn ($q) => $q->where('user_id', '!=', $excludeUserId))
                ->exists();
            $dupWrkEmail = Worker::whereRaw('LOWER(email) = ?', [$email])
                ->when($excludeWorkerId, fn ($q) => $q->where('id', '!=', $excludeWorkerId))
                ->exists();
            if ($dupUserEmail || $dupEmpEmail || $dupWrkEmail) {
                $errors['email'] = 'This Email ID is already registered. Duplicate entry is not allowed.';
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        $data[$nameField] = $name;
        $data['employee_code'] = $empCode !== '' ? $empCode : null;
        $data[$mobileField] = $mobile !== '' ? $mobile : null;
        $data['aadhaar_number'] = $aadhaar !== '' ? $aadhaar : null;
        $data['pan_number'] = $pan !== '' ? $pan : null;
        $data['bank_account_number'] = $bankAcc !== '' ? $bankAcc : null;
        $data['bank_ifsc'] = $ifsc !== '' ? $ifsc : null;
        $data['email'] = $email !== '' ? $email : null;

        return $data;
    }
}

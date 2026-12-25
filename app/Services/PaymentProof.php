<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class PaymentProof
{
    public const MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf', 'application/x-pdf' => 'pdf'];

    public function store(Request $request, bool $normalizeAmount): array
    {
        $input = $request->all();
        if ($normalizeAmount && is_string($input['claimed_amount'] ?? null) && preg_match('/^[\d.\s]+$/', $input['claimed_amount'])) {
            $input['claimed_amount'] = preg_replace('/\D/', '', $input['claimed_amount']);
        }
        $check = Validator::make($input, [
            'claimed_amount' => 'required|numeric|min:1|max:9999999999999.99',
            'transfer_at' => 'required|date', 'sender_name' => 'required|string|max:150', 'sender_bank' => 'nullable|string|max:100',
            'proof' => ['bail', 'required', 'file', 'max:5120', 'mimetypes:'.implode(',', array_keys(self::MIME))],
        ], ['proof.*' => 'Pilih bukti transfer JPG, PNG, atau PDF yang valid (maksimal 5 MB).']);
        $data = $check->validate();
        $upload = $data['proof'];
        $path = $upload->getPathname();
        $ext = self::MIME[$upload->getMimeType()];
        $valid = $ext === 'pdf' ? file_get_contents($path, false, null, 0, 5) === '%PDF-' : (bool) @getimagesize($path);
        if (!$valid) {
            throw ValidationException::withMessages(['proof' => 'Struktur berkas bukti pembayaran tidak valid.']);
        }
        $file = bin2hex(random_bytes(24)).'.'.$ext;
        $directory = storage_path('app/private/payments');
        $absolute = $directory.DIRECTORY_SEPARATOR.$file;
        try {
            $upload->move($directory, $file);
            $hash = hash_file('sha256', $absolute);
            if (!$hash) {
                throw new RuntimeException('Bukti pembayaran gagal dibaca.');
            }
        } catch (Throwable $exception) {
            File::delete($absolute);
            throw $exception;
        }

        return [$absolute, [
            'claimed_amount' => $data['claimed_amount'], 'transfer_at' => date('Y-m-d H:i:s', strtotime($data['transfer_at'])),
            'sender_name' => $data['sender_name'], 'sender_bank' => $data['sender_bank'] ?? null,
            'file_path_private' => 'payments/'.$file, 'file_hash' => $hash,
        ]];
    }
}

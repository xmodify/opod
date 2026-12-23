<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Auth\User as Authenticatable; // สำคัญ: ใช้แทน Model
use Illuminate\Support\Facades\Crypt;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Hospital extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $fillable = [
        'hospcode',
        'name',
        'token_api',
        'contact',
        'is_active',
    ];

    protected $hidden = [
        'token_api',
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * เข้ารหัส token_api ด้วย APP_KEY (AES-256) ก่อนบันทึกลงฐานข้อมูลเสมอ
     */
    public function setTokenApiAttribute(?string $value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['token_api'] = $value;
            return;
        }

        if (self::isEncryptedToken($value)) {
            $this->attributes['token_api'] = $value;
            return;
        }

        $this->attributes['token_api'] = Crypt::encryptString($value);
    }

    /**
     * ถอดรหัส token_api เพื่อใช้งานภายในระบบหรือเมื่อ Admin กดแสดง/คัดลอก
     */
    public function getDecryptedTokenApi(): ?string
    {
        $raw = $this->attributes['token_api'] ?? null;
        if ($raw === null || $raw === '') {
            return null;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (DecryptException) {
            return $raw;
        }
    }

    /**
     * คืนค่า Token แบบปิดบังตรงกลางสำหรับแสดงบนหน้าเว็บโดยไม่เปิดเผยค่าจริงใน HTML
     */
    public function getMaskedTokenApi(): string
    {
        $plain = $this->getDecryptedTokenApi();
        if ($plain === null || $plain === '') {
            return '';
        }

        $len = strlen($plain);
        if ($len <= 12) {
            return str_repeat('•', max(8, $len));
        }

        return substr($plain, 0, 6) . '••••••••' . substr($plain, -5);
    }

    /**
     * ตรวจสอบว่าสตริงเป็น payload ที่เข้ารหัสด้วย Laravel Crypt แล้วหรือไม่
     */
    public static function isEncryptedToken(?string $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        try {
            Crypt::decryptString($value);
            return true;
        } catch (DecryptException) {
            return false;
        }
    }

    // ถ้าใช้ hospcode เป็นตัว login
    public function getAuthIdentifierName()
    {
        return 'hospcode';
    }

    /**
     * Determine if the current API token has a given ability (fail-closed).
     */
    public function tokenCan(string $ability): bool
    {
        if ($this->accessToken) {
            return $this->accessToken->can($ability) || $this->accessToken->can('*');
        }
        return false;
    }
}

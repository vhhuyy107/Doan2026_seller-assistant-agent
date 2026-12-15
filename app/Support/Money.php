<?php

namespace App\Support;

/**
 * Helper tính và hiển thị tiền VNĐ bằng chuỗi thập phân (BCMath), không dùng float.
 * Dùng chung cho giỏ hàng và thanh toán.
 */
class Money
{
    /**
     * Giá trị lớn nhất lưu được trong cột DECIMAL(15,2).
     */
    public const MAX_DECIMAL_15_2 = '9999999999999.99';

    /**
     * Chuẩn hóa chuỗi số thập phân về 2 chữ số sau dấu chấm cho bcmath.
     */
    public static function normalize(string $value): string
    {
        $trimmed = trim($value);
        if (!preg_match('/^-?\d+(\.\d+)?$/', $trimmed)) {
            return '0.00';
        }

        return bcadd($trimmed, '0', 2);
    }

    /**
     * Định dạng chuỗi DECIMAL(15,2) sang hiển thị tiền VNĐ, không ép kiểu float.
     */
    public static function formatVnd(string $decimalAmount): string
    {
        $parts = explode('.', $decimalAmount);
        $intPart = $parts[0] === '' ? '0' : $parts[0];
        $decPart = isset($parts[1]) ? rtrim($parts[1], '0') : '';

        $formattedInt = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $intPart);

        return $decPart !== ''
            ? $formattedInt . ',' . $decPart . ' ₫'
            : $formattedInt . ' ₫';
    }

    /**
     * Kiểm tra số tiền có lưu được trong DECIMAL(15,2) hay không.
     */
    public static function fitsDecimal15(string $amount): bool
    {
        return bccomp($amount, '0', 2) >= 0
            && bccomp($amount, self::MAX_DECIMAL_15_2, 2) <= 0;
    }
}

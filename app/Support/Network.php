<?php

namespace App\Support;

/**
 * Tìm địa chỉ IP mạng nội bộ của máy đang chạy server,
 * để hiện mã QR cho mọi người quét vào chơi.
 */
class Network
{
    /** Các IP nội bộ của máy này (192.168.x.x, 10.x.x.x, 172.16-31.x.x). */
    public static function lanIps(): array
    {
        $ips = gethostbynamel(gethostname()) ?: [];

        $ips = array_values(array_filter($ips, fn ($ip) => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            && ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE)
        ));

        // Ưu tiên 192.168.x.x (thường là wifi), đẩy IP của máy ảo (192.168.56.x) xuống cuối
        usort($ips, function ($a, $b) {
            $score = fn ($ip) => str_starts_with($ip, '192.168.56.') ? 3
                : (str_starts_with($ip, '192.168.') ? 0 : (str_starts_with($ip, '10.') ? 1 : 2));

            return $score($a) <=> $score($b);
        });

        return $ips;
    }

    /** Link vào chơi cho điện thoại, ví dụ http://192.168.1.25:8000/play */
    public static function playUrl(): string
    {
        if ($custom = config('app.game_url')) {
            return rtrim($custom, '/').'/play';
        }

        $request = request();
        $host = $request->getHost();

        // Nếu màn chiếu đang mở bằng localhost thì thay bằng IP mạng nội bộ
        if (in_array($host, ['localhost', '127.0.0.1', '::1'])) {
            $host = self::lanIps()[0] ?? $host;
        }

        return $request->getScheme().'://'.$host.':'.$request->getPort().'/play';
    }
}

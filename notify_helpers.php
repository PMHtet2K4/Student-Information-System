<?php

if (!function_exists('sis_notice_redirect')) {
    function sis_notice_payload(string $type, string $message): string
    {
        return json_encode(
            ['type' => $type, 'message' => $message],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    function sis_notice_script(string $type, string $message, ?string $url = null, bool $useReferrer = false): string
    {
        $payload = sis_notice_payload($type, $message);
        $typeJson = json_encode($type, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $messageJson = json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $useReferrerJson = $useReferrer ? 'true' : 'false';
        $targetJson = $url !== null
            ? json_encode($url, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : 'null';

        $resolver = $useReferrer
            ? "document.referrer || ''"
            : $targetJson;

        return "<script>
            (function () {
                var type = $typeJson;
                var message = $messageJson;
                try { sessionStorage.setItem('sis_notice', $payload); } catch (e) {}

                var rawTarget = $resolver;
                if (!rawTarget) {
                    window.history.back();
                    return;
                }

                try {
                    var target = new URL(rawTarget, window.location.href);
                    target.searchParams.set('sis_notice_type', type);
                    target.searchParams.set('sis_notice_message', message);
                    window.location.replace(target.toString());
                } catch (e) {
                    if ($useReferrerJson && document.referrer) {
                        window.location.replace(document.referrer);
                    } else if (rawTarget) {
                        window.location.href = rawTarget;
                    } else {
                        window.history.back();
                    }
                }
            })();
        </script>";
    }

    function sis_notice_redirect(string $type, string $message, string $url): void
    {
        echo sis_notice_script($type, $message, $url, false);
        exit();
    }

    function sis_notice_back(string $type, string $message): void
    {
        echo sis_notice_script($type, $message, null, true);
        exit();
    }
}

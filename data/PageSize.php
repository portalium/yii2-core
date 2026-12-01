<?php

namespace portalium\data;

use Yii;
use yii\rest\Controller as RestController;

/**
 * The page size every list uses: the size the user chose on any list in this session, else the `theme::page_size`
 * setting. Portalium data providers apply it through PageSizeTrait; lists that are not built on them
 * (pages the browser loads, queries sent elsewhere) read it with current().
 */
class PageSize
{
    public const SESSION_KEY = 'theme::page_size';

    /** Yii's Pagination::$defaultPageSize, used when the setting cannot be read */
    public const DEFAULT = 20;

    public const MAX = 100;

    /**
     * @param string|null $key a list that keeps its own choice (PageSizeTrait::$pageSizeKey)
     */
    public static function current(?string $key = null): int
    {
        return min(self::MAX, self::chosen($key) ?? self::setting() ?? self::DEFAULT);
    }

    /**
     * @return int|null the size the user chose in this session, null when there is none or no session
     */
    public static function chosen(?string $key = null): ?int
    {
        $session = self::session();

        return $session === null ? null : self::normalize($session->get(self::sessionKey($key)));
    }

    public static function remember(int $size, ?string $key = null): void
    {
        $session = self::session();
        if ($session !== null) {
            $session->set(self::sessionKey($key), $size);
        }
    }

    public static function setting(): ?int
    {
        return Yii::$app->has('setting') ? self::normalize(Yii::$app->setting->getValue('theme::page_size')) : null;
    }

    /**
     * @param mixed $value
     * @return int|null positive integer, or null when the value is not a valid page size
     */
    public static function normalize($value): ?int
    {
        if (is_int($value)) {
            return $value >= 1 ? $value : null;
        }
        if (!is_string($value) || !ctype_digit($value)) {
            return null;
        }

        $value = (int) $value;
        return $value >= 1 ? $value : null;
    }

    private static function sessionKey(?string $key): string
    {
        return self::SESSION_KEY . ($key !== null ? '::' . $key : '');
    }

    /**
     * REST requests do not keep the page size in the session.
     * @return \yii\web\Session|null
     */
    private static function session()
    {
        if (!Yii::$app->has('session') || Yii::$app->controller instanceof RestController) {
            return null;
        }

        return Yii::$app->getSession();
    }
}

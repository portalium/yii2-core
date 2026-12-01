<?php

namespace portalium\web;

use Yii;

/**
 * Session that serves a configured set of GET paths without the session lock.
 *
 * PHP's file session handler locks the session for the whole request. A page that lists 40 images then gets its
 * images one at a time, each waiting for the previous one to finish bootstrapping and checking access. On the paths
 * in [[readOnlyPaths]] the session is read with `read_and_close`: identity, workspace and access checks see the same
 * data as before, but nothing is locked and nothing written during the request is saved.
 *
 * Only GET and HEAD requests whose path is listed exactly are affected; anything else behaves like [[\yii\web\Session]].
 * List only endpoints that never need to change the session (file and image downloads), never login or logout.
 */
class Session extends \yii\web\Session
{
    /**
     * @var string[] request paths (pathInfo, no leading slash) served read-only, e.g. `event/event/image`
     */
    public $readOnlyPaths = [];

    /**
     * @var string[] keys the stored session must already hold to be read read-only. Without them the request would
     * have to write the session (log in from the identity cookie, adopt the session into the tracker), and those
     * writes are lost read-only, so the request is served with the normal, locking session instead.
     */
    public $requiredKeys = ['__id'];

    /**
     * @var bool|null whether this request reads the session read-only; decided on first use
     */
    private $_readOnly;

    /**
     * @var bool whether the read-only session data has been loaded into $_SESSION
     */
    private $_loaded = false;

    public function open()
    {
        if (!$this->getIsReadOnly()) {
            parent::open();

            return;
        }
        if ($this->_loaded) {
            return;
        }
        $this->_loaded = true;

        if (!$this->getHasSessionId()) {
            // No session yet: logging in from the identity cookie has to write it.
            $this->openLocking();

            return;
        }

        $this->registerSessionHandler();
        if ($this->getUseCookies() !== false) {
            session_set_cookie_params($this->getCookieParams());
        }
        if (!(YII_DEBUG ? session_start(['read_and_close' => true]) : @session_start(['read_and_close' => true]))) {
            $error = error_get_last();
            Yii::error($error['message'] ?? 'Failed to read the session.', __METHOD__);
            $this->openLocking();

            return;
        }
        foreach ($this->requiredKeys as $key) {
            if (!isset($_SESSION[$key])) {
                $this->openLocking();

                return;
            }
        }
    }

    /**
     * Gives up read-only for this request and opens the normal session.
     */
    private function openLocking()
    {
        $this->_readOnly = false;
        parent::open();
    }

    /**
     * Whether this request reads the session without locking or saving it.
     *
     * @return bool
     */
    public function getIsReadOnly()
    {
        if ($this->_readOnly === null) {
            $this->_readOnly = $this->resolveReadOnly();
        }

        return $this->_readOnly;
    }

    /**
     * @return bool
     */
    protected function resolveReadOnly()
    {
        if (empty($this->readOnlyPaths) || Yii::$app === null || !Yii::$app->has('request')) {
            return false;
        }
        $request = Yii::$app->getRequest();
        if (!$request instanceof \yii\web\Request || !in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return false;
        }
        try {
            $path = $request->getPathInfo();
        } catch (\Exception $e) {
            return false;
        }

        return in_array($path, $this->readOnlyPaths, true);
    }
}

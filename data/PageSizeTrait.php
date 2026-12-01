<?php

namespace portalium\data;

use Yii;
use yii\data\Pagination;
use yii\web\Request;

/**
 * Sets the page size of a data provider in this order:
 * the value in the URL, the value the user chose on any list in this session,
 * the value given by the code that built the provider, the `theme::page_size` setting (see PageSize).
 * A size chosen in the URL is kept in the session and used by every list.
 */
trait PageSizeTrait
{
    /**
     * @var string|null session key suffix for a list that keeps its own page size choice.
     * Defaults to null: the list shares the choice made on any other list.
     */
    public $pageSizeKey;

    /**
     * @var int upper page size limit, used when the pagination keeps Yii's default limit.
     */
    public $maxPageSize = PageSize::MAX;

    protected function applyPageSize()
    {
        $pagination = $this->getPagination();
        if ($pagination === false) {
            return;
        }

        if ($pagination->pageSizeLimit === [1, 50]) {
            $pagination->pageSizeLimit = [1, $this->maxPageSize];
        }

        $request = Yii::$app->getRequest();
        $params = $pagination->params;
        if ($params === null) {
            $params = $request instanceof Request ? $request->getQueryParams() : [];
        }

        $requested = PageSize::normalize($params[$pagination->pageSizeParam] ?? null);
        if ($requested !== null && empty($pagination->pageSizeLimit)) {
            // setPageSize() clamps only when a limit is set
            $requested = min($requested, $this->maxPageSize);
        }
        if ($requested !== null) {
            $pagination->setPageSize($requested, true);
            PageSize::remember($pagination->getPageSize(), $this->pageSizeKey);
            return;
        }

        $stored = PageSize::chosen($this->pageSizeKey);
        if ($stored !== null) {
            $pagination->setPageSize($stored, true);
            return;
        }

        if ($this->hasConfiguredPageSize($pagination)) {
            return;
        }

        $pagination->setPageSize(PageSize::setting() ?? $pagination->defaultPageSize, true);
    }

    /**
     * Whether the page size was set by the code that built the provider
     * (`'pagination' => ['pageSize' => ...]` or `$provider->pagination->pageSize = ...`).
     * Reading `$pagination->pageSize` or `->page` before the models are prepared also fills it,
     * and the setting default is then skipped for that provider.
     */
    protected function hasConfiguredPageSize(Pagination $pagination)
    {
        $reader = \Closure::bind(function () {
            return $this->_pageSize;
        }, $pagination, Pagination::class);

        return $reader() !== null;
    }
}

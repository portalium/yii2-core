<?php

namespace portalium\widgets;

use diginova\pagesizer\LinkPageSizer;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

/**
 * Pager, page sizer and summary sections shared by GridView and ListView.
 */
trait PagerTrait
{
    /**
     * @var array the configuration for the page sizer widget. The "class" element selects the widget class.
     */
    public $pageSizer = [];

    /**
     * @var array|null `['urlParams' => ['key' => 'value', '#' => 'anchor']]` appended to pager and page sizer URLs.
     */
    public $paginationParams;

    /**
     * Fills the pager defaults without dropping the configuration given by the view.
     */
    protected function initPager()
    {
        $this->pager = ArrayHelper::merge([
            'class' => 'yii\bootstrap5\LinkPager',
            'options' => [
                'class' => 'pagination justify-content-end',
            ],
        ], $this->pager);

        // only pagers that have these properties get the first/last buttons
        if (
            is_a($this->pager['class'], 'yii\bootstrap5\LinkPager', true)
            || is_a($this->pager['class'], 'yii\widgets\LinkPager', true)
        ) {
            $this->pager += [
                'firstPageLabel' => '&laquo;',
                'prevPageLabel' => '&lsaquo;',
                'nextPageLabel' => '&rsaquo;',
                'lastPageLabel' => '&raquo;',
            ];
        }
    }

    /**
     * Renders a section of the specified name.
     * @param string $name the section name, e.g., `{summary}`, `{items}`.
     * @return string|bool the rendering result of the section, or false if the named section is not supported.
     */
    public function renderSection($name)
    {
        switch ($name) {
            case '{pagesizer}':
                return $this->renderPagesizer();
            case '{summary}':
                return '<div class="d-flex align-items-center">' . parent::renderSummary() . '</div>';
            default:
                return parent::renderSection($name);
        }
    }

    public function renderPager()
    {
        return $this->appendPaginationParams(parent::renderPager(), 'href');
    }

    /**
     * Renders the page sizer.
     * @return string the rendering result
     */
    public function renderPagesizer()
    {
        $pagination = $this->dataProvider->getPagination();
        if ($pagination === false || $this->dataProvider->getCount() <= 0) {
            return '';
        }
        $pageSizer = $this->pageSizer;
        $class = ArrayHelper::remove($pageSizer, 'class', LinkPageSizer::className());
        $pageSizer['pagination'] = $pagination;
        $pageSizer['view'] = $this->getView();

        return $this->appendPaginationParams($class::widget($pageSizer), 'redirect-url');
    }

    /**
     * Appends `paginationParams['urlParams']` to every URL in the given attribute.
     * @param string $html
     * @param string $attribute
     * @return string
     */
    protected function appendPaginationParams($html, $attribute)
    {
        if (empty($this->paginationParams['urlParams'])) {
            return $html;
        }

        return preg_replace_callback('/(?<![\w-])' . $attribute . '="([^"]*)"/', function ($matches) use ($attribute) {
            $url = Html::decode($matches[1]);
            $anchors = [];
            foreach ((array) $this->paginationParams['urlParams'] as $key => $value) {
                if ($key === '#') {
                    $anchors[] = $value;
                    continue;
                }
                $url .= (strpos($url, '?') === false ? '?' : '&') . rawurlencode($key) . '=' . rawurlencode($value);
            }
            if ($anchors !== []) {
                $url .= '#' . implode(',', $anchors);
            }

            return $attribute . '="' . Html::encode($url) . '"';
        }, $html);
    }
}

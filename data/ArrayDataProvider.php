<?php

namespace portalium\data;

class ArrayDataProvider extends \yii\data\ArrayDataProvider
{
    use PageSizeTrait;

    protected function prepareModels()
    {
        $this->applyPageSize();
        return parent::prepareModels();
    }
}

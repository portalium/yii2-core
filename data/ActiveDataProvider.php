<?php

namespace portalium\data;

class ActiveDataProvider extends \yii\data\ActiveDataProvider
{
    use PageSizeTrait;

    protected function prepareModels()
    {
        $this->applyPageSize();
        return parent::prepareModels();
    }
}

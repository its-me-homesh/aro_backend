<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait PreventsDeletion
{
    /**
     * Boot the trait.
     *
     * @return void
     */
    public static function bootPreventsDeletion()
    {
        static::deleting(function (Model $model) {
            $forbiddenRelationCounts = $model->getForbiddenRelationCounts();
            if (!empty($forbiddenRelationCounts)) {
                $message = 'Cannot delete this model as it has the following related records:' . PHP_EOL;
                foreach ($forbiddenRelationCounts as $relation => $count) {
                    $message .= "- $relation: $count" . PHP_EOL;
                }
                throw new \Exception($message);
            }
        });
    }

    /**
     * Get the counts of forbidden relations.
     *
     * @return array
     */
    public function getForbiddenRelationCounts()
    {
        $forbiddenRelations = $this->getForbiddenRelations();

        $counts = [];

        foreach ($forbiddenRelations as $relation) {
            $count = $this->{$relation}()->count();
            if ($count > 0) {
                $counts[$relation] = $count;
            }
        }

        return $counts;
    }

    /**
     * Get the list of forbidden relations.
     *
     * @return array
     */
    public function getForbiddenRelations()
    {
        return [];
    }
}

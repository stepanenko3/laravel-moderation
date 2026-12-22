<?php

namespace Stepanenko3\Moderation;

use Illuminate\Database\Eloquent\{Builder, Model, Scope};

class ModerationScope implements Scope
{
    /**
     * All of the extensions to be added to the builder.
     *
     * @var array
     */
    protected $extensions = [
        'WithPending',
        'WithRejected',
        'WithPostponed',
        'WithAnyStatus',
        'Pending',
        'Rejected',
        'Postponed',
        'Approved',
        'Approve',
        'Reject',
        'Postpone',
        'Pend',
    ];

    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $strict = (isset($model::$strictModeration))
            ? $model::$strictModeration
            : config('moderation.strict');

        if ($strict) {
            $builder->where($model->getQualifiedStatusColumn(), '=', Status::APPROVED);
        } else {
            $builder->where($model->getQualifiedStatusColumn(), '!=', Status::REJECTED);
        }

        $this->extend($builder);
    }

    /**
     * Remove the scope from the given Eloquent query builder.
     *
     * (This method exists in order to achieve compatibility with laravel 5.1.*)
     */
    public function remove(Builder $builder, Model $model): void
    {
        $builder->withoutGlobalScope($this);

        $column = $model->getQualifiedStatusColumn();
        $query = $builder->getQuery();

        $bindingKey = 0;

        foreach ((array) $query->wheres as $key => $where) {
            if ($this->isModerationConstraint($where, $column)) {
                $this->removeWhere($query, $key);

                // Here SoftDeletingScope simply removes the where
                // but since we use Basic where (not Null type)
                // we need to get rid of the binding as well
                $this->removeBinding($query, $bindingKey);
            }

            // Check if where is either NULL or NOT NULL type,
            // if that's the case, don't increment the key
            // since there is no binding for these types
            if (!in_array($where['type'], ['Null', 'NotNull'])) {
                $bindingKey++;
            }
        }
    }

    /**
     * Extend the query builder with the needed functions.
     */
    public function extend(Builder $builder): void
    {
        foreach ($this->extensions as $extension) {
            $this->{"add{$extension}"}($builder);
        }
    }

    /**
     * Add the with-pending extension to the builder.
     */
    protected function addWithPending(Builder $builder): void
    {
        $builder->macro('withPending', function (Builder $builder) {
            $this->remove($builder, $builder->getModel());

            return $builder->whereIN($this->getStatusColumn($builder), [Status::APPROVED, Status::PENDING]);
        });
    }

    /**
     * Add the with-rejected extension to the builder.
     */
    protected function addWithRejected(Builder $builder): void
    {
        $builder->macro('withRejected', function (Builder $builder) {
            $this->remove($builder, $builder->getModel());

            return $builder->whereIN(
                $this->getStatusColumn($builder),
                [Status::APPROVED, Status::REJECTED]
            );
        });
    }

    /**
     * Add the with-postpone extension to the builder.
     */
    protected function addWithPostponed(Builder $builder): void
    {
        $builder->macro('withPostponed', function (Builder $builder) {
            $this->remove($builder, $builder->getModel());

            return $builder->whereIN(
                $this->getStatusColumn($builder),
                [Status::APPROVED, Status::POSTPONED]
            );
        });
    }

    /**
     * Add the with-any-status extension to the builder.
     */
    protected function addWithAnyStatus(Builder $builder): void
    {
        $builder->macro('withAnyStatus', function (Builder $builder) {
            $this->remove($builder, $builder->getModel());

            return $builder;
        });
    }

    /**
     * Add the Approved extension to the builder.
     */
    protected function addApproved(Builder $builder): void
    {
        $builder->macro('approved', function (Builder $builder) {
            $model = $builder->getModel();

            $this->remove($builder, $model);

            $builder->where($model->getQualifiedStatusColumn(), '=', Status::APPROVED);

            return $builder;
        });
    }

    /**
     * Add the Pending extension to the builder.
     */
    protected function addPending(Builder $builder): void
    {
        $builder->macro('pending', function (Builder $builder) {
            $model = $builder->getModel();

            $this->remove($builder, $model);

            $builder->where($model->getQualifiedStatusColumn(), '=', Status::PENDING);

            return $builder;
        });
    }

    /**
     * Add the Rejected extension to the builder.
     */
    protected function addRejected(Builder $builder): void
    {
        $builder->macro('rejected', function (Builder $builder) {
            $model = $builder->getModel();

            $this->remove($builder, $model);

            $builder->where($model->getQualifiedStatusColumn(), '=', Status::REJECTED);

            return $builder;
        });
    }

    /**
     * Add the Postponed extension to the builder.
     */
    protected function addPostponed(Builder $builder): void
    {
        $builder->macro('postponed', function (Builder $builder) {
            $model = $builder->getModel();

            $this->remove($builder, $model);

            $builder->where($model->getQualifiedStatusColumn(), '=', Status::POSTPONED);

            return $builder;
        });
    }

    /**
     * Add the Approve extension to the builder.
     */
    protected function addApprove(Builder $builder): void
    {
        $builder->macro('approve', function (Builder $builder, $id = null) {
            $builder->withAnyStatus();

            return $this->updateModerationStatus($builder, $id, Status::APPROVED);
        });
    }

    /**
     * Add the Reject extension to the builder.
     */
    protected function addReject(Builder $builder): void
    {
        $builder->macro('reject', function (Builder $builder, $id = null) {
            $builder->withAnyStatus();

            return $this->updateModerationStatus($builder, $id, Status::REJECTED);
        });
    }

    /**
     * Add the Postpone extension to the builder.
     */
    protected function addPostpone(Builder $builder): void
    {
        $builder->macro('postpone', function (Builder $builder, $id = null) {
            $builder->withAnyStatus();

            return $this->updateModerationStatus($builder, $id, Status::POSTPONED);
        });
    }

    /**
     * Add the Postpone extension to the builder.
     */
    protected function addPend(Builder $builder): void
    {
        $builder->macro('pend', function (Builder $builder, $id = null) {
            $builder->withAnyStatus();

            return $this->updateModerationStatus($builder, $id, Status::PENDING);
        });
    }

    /**
     * Get the "deleted at" column for the builder.
     *
     * @return string
     */
    protected function getStatusColumn(Builder $builder)
    {
        if ($builder->getQuery()->joins && count($builder->getQuery()->joins) > 0) {
            return $builder->getModel()->getQualifiedStatusColumn();
        }

        return $builder->getModel()->getStatusColumn();
    }

    /**
     * Remove scope constraint from the query.
     *
     * @param int $key
     * @param mixed $query
     *
     * @internal param \Illuminate\Database\Query\Builder $builder
     */
    protected function removeWhere($query, $key): void
    {
        unset($query->wheres[$key]);

        $query->wheres = array_values($query->wheres);
    }

    /**
     * Remove scope constraint from the query.
     *
     * @param int $key
     * @param mixed $query
     *
     * @internal param \Illuminate\Database\Query\Builder $builder
     */
    protected function removeBinding($query, $key): void
    {
        $bindings = $query->getRawBindings()['where'];

        unset($bindings[$key]);

        $query->setBindings($bindings);
    }

    protected function isModerationConstraint(array $where, $column)
    {
        if (isset($where['column'])) {
            return $where['column'] == $column;
        }

        return false;
    }

    /**
     * @param mixed $id
     * @param mixed $status
     *
     * @return bool|int
     */
    private function updateModerationStatus(Builder $builder, $id, $status)
    {
        $model = $builder->getModel();

        // If $id parameter is passed then update the specified model
        if ($id) {
            $model = $builder->findOrFail($id);

            $model->{$model->getStatusColumn()} = $status;
            $model->{$model->getModeratedAtColumn()} = now();

            // if moderated_by in enabled then append it to the update
            if ($moderatedBy = $model->getModeratedByColumn()) {
                // No user in a queue job or a console command.
                $model->{$moderatedBy} = auth()->id();
            }

            $model->save();

            return $model;
        }

        $update = [
            $model->getStatusColumn() => $status,
            $model->getModeratedAtColumn() => now(),
        ];

        // if moderated_by in enabled then append it to the update
        if ($moderatedBy = $model->getModeratedByColumn()) {
            $update[$moderatedBy] = auth()->id();
        }

        return $builder->update($update);
    }
}

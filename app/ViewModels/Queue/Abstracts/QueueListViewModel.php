<?php

namespace OGame\ViewModels\Queue\Abstracts;

class QueueListViewModel
{
    /**
     * Constructor.
     *
     * @param array<QueueViewModel> $queue
     */
    public function __construct(
        /**
         * List of queue items.
         */
        public array $queue
    ) {
    }

    /**
     * Get amount of items in the queue.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->queue);
    }

    /**
     * Check if the queue is full.
     *
     * @param int $slots How many items fit in the queue, with the one in progress.
     * @return bool
     */
    public function isQueueFull(int $slots): bool
    {
        return count($this->queue) >= $slots;
    }
}

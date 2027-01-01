<?php
namespace MYD\Duplicator\Core;

use InvalidArgumentException;
use LogicException;

final class JobStateMachine
{
    /** @var array<string, string[]> */
    private static $transitions = array(
        JobState::PENDING => array(JobState::SCANNING, JobState::FAILED, JobState::CANCELLED),
        JobState::SCANNING => array(JobState::ARCHIVING, JobState::FAILED, JobState::CANCELLED),
        JobState::ARCHIVING => array(JobState::FINALIZING, JobState::FAILED, JobState::CANCELLED),
        JobState::FINALIZING => array(JobState::COMPLETED, JobState::FAILED, JobState::CANCELLED),
        JobState::COMPLETED => array(),
        JobState::FAILED => array(),
        JobState::CANCELLED => array(),
    );

    /** @return string */
    public function transition($current, $next)
    {
        if (!in_array($current, JobState::all(), true)) {
            throw new InvalidArgumentException('Unknown current job state.');
        }
        if (!in_array($next, JobState::all(), true)) {
            throw new InvalidArgumentException('Unknown next job state.');
        }
        if (!in_array($next, self::$transitions[$current], true)) {
            throw new LogicException(sprintf('Invalid job transition: %s -> %s', $current, $next));
        }
        return $next;
    }

    /** @return string[] */
    public function allowedTransitions($current)
    {
        if (!in_array($current, JobState::all(), true)) {
            throw new InvalidArgumentException('Unknown current job state.');
        }
        return self::$transitions[$current];
    }
}

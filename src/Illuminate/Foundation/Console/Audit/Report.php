<?php

namespace Illuminate\Foundation\Console\Audit;

/**
 * Collects the outcome of an audit.
 */
final class Report
{
    public const int CLEAN = 0;

    public const int VULNERABLE = 1;

    public const int INCOMPLETE = 2;

    /** @var list<array{name: string, version: string, checked_as: string|null, register: string, unknown_upstream: list<string>}> */
    public array $packages = [];

    /** @var list<Finding> */
    public array $findings = [];

    /** @var list<Finding> */
    public array $ignored = [];

    /** @var list<Finding> */
    public array $undetermined = [];

    /** @var list<string> */
    public array $warnings = [];

    /** @var list<string> */
    public array $errors = [];

    /**
     * @param  list<string>  $ignore
     */
    public function __construct(private readonly array $ignore = [])
    {
    }

    public function add(Finding $finding): void
    {
        if ($finding->isIgnoredBy($this->ignore)) {
            $this->ignored = $this->merge($this->ignored, $finding);
        } elseif ($finding->status === FindingStatus::Undetermined) {
            $this->undetermined = $this->merge($this->undetermined, $finding);
        } else {
            $this->findings = $this->merge($this->findings, $finding);
        }
    }

    public function isComplete(): bool
    {
        return $this->errors === [] && $this->undetermined === [];
    }

    /**
     * Findings win over an incomplete check: they are certain, whatever the rest would have shown.
     */
    public function exitCode(): int
    {
        return match (true) {
            $this->findings !== [] => self::VULNERABLE,
            ! $this->isComplete() => self::INCOMPLETE,
            default => self::CLEAN,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $toArray = static fn (Finding $finding): array => $finding->toArray();

        return [
            'fledge_audit_version' => 1,
            'status' => match ($this->exitCode()) {
                self::CLEAN => 'clean',
                self::VULNERABLE => 'vulnerable',
                default => 'incomplete',
            },
            'complete' => $this->isComplete(),
            'packages' => $this->packages,
            'findings' => array_map($toArray, $this->findings),
            'ignored' => array_map($toArray, $this->ignored),
            'undetermined' => array_map($toArray, $this->undetermined),
            'warnings' => $this->warnings,
            'errors' => $this->errors,
        ];
    }

    /**
     * @param  list<Finding>  $findings
     * @return list<Finding>
     */
    private function merge(array $findings, Finding $finding): array
    {
        foreach ($findings as $key => $existing) {
            if ($existing->isSameAs($finding)) {
                $findings[$key] = $existing->mergedWith($finding);

                return $findings;
            }
        }

        $findings[] = $finding;

        return $findings;
    }
}

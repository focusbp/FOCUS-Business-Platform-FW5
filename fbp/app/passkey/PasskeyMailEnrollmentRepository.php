<?php
/** The application repository retains authority over active account types. */
trait PasskeyMailEnrollmentRepository {
    protected function mailEnrollmentRows(string $email): array { return $this->users->getall(); }
    public function mailEnrollmentCandidates(string $email): array {
        $matches=[];
        foreach ($this->mailEnrollmentRows($email) as $row) {
            if (!is_string($row['email']??null) || strcasecmp($row['email'],$email)!==0) continue;
            try {$matches[]=$this->user((int)$row['id']);} catch (RuntimeException $ignored) {}
        }
        return $matches;
    }
    public function assertMailEnrollmentUser(array $user): void {}
}

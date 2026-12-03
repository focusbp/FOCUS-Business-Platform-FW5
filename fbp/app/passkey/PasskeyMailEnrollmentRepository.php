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
    public function clearLegacyEnrollment(int $userId): void {
        $u=$this->user($userId);
        if (!empty($u['password_reset_token_hash'])) {
            $this->users->update(['id'=>$userId,'password_reset_token_hash'=>'','password_reset_token_expires_at'=>0,'password_reset_token_sent_at'=>0]);
        }
    }
}

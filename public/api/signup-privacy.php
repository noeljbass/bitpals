<?php
declare(strict_types=1);
const BB59_TERMS='2026-12-08-1';
function bb59_terms(string $uid): ?array {$q=bb_db()->prepare('SELECT terms_version,accepted_at FROM bb59_terms_acceptance WHERE user_id=?');$q->execute([$uid]);return $q->fetch()?:null;}
function bb57_privacy(string $uid): array {return ['publicAllowed'=>true];}
function bb57_age_dispatch(string $action,string $method): void {
 if(!in_array($action,['signup-policy','signup-age','parent-approval-check'],true))return;
 unset($_SESSION['signup_child'],$_SESSION['signup_age']);
 if($action==='signup-policy'&&$method==='GET')bb_json(['ok'=>true,'route'=>'self','termsVersion'=>BB59_TERMS]);
 if($action==='signup-age')bb_error('The age step has been removed. Refresh signup to continue.',410,'age_step_removed');
 if($action==='parent-approval-check')bb_error('Parent invitations have been discontinued. Open signup to create an account.',410,'approval_removed');
 bb_error('Unsupported signup check.',405);
}
function bb57_signup_selection(array $b): array {
 unset($_SESSION['signup_child'],$_SESSION['signup_age']);
 if(array_key_exists('parentPermit',$b))throw new DomainException('Parent invitations have been discontinued. Refresh signup to continue.');
 if(array_key_exists('ageBand',$b)||array_key_exists('dateOfBirth',$b))throw new DomainException('We no longer collect an age or birthday. Refresh signup to continue.');
 if(($b['termsVersion']??null)!==BB59_TERMS)throw new DomainException('Agree to the current Terms of Service and acknowledge the Privacy notice before creating an account.');
 return [];
}
function bb57_signup_commit(string $uid,array $selection): void {bb_db()->prepare('INSERT INTO bb59_terms_acceptance (user_id,terms_version,accepted_at) VALUES (?,?,?)')->execute([$uid,BB59_TERMS,bb_now()]);}
// Legacy retention only. No new consent records can be created.
function bb57_expire_approvals(bool $apply): int {$q=bb_db()->prepare('SELECT COUNT(*) FROM bb57_parent_approvals WHERE used_at IS NULL AND expires_at<?');$q->execute([bb_now()]);$n=(int)$q->fetchColumn();if($apply)bb_db()->prepare('DELETE FROM bb57_parent_approvals WHERE used_at IS NULL AND expires_at<?')->execute([bb_now()]);return $n;}

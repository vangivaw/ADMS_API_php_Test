<?php
declare(strict_types=1);
require_once __DIR__.'/../vendor/autoload.php';
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AttestationStatement\NoneAttestationStatementSupport;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\PublicKeyCredential;
use Webauthn\CredentialRecord;

final class WebAuthnService {
 private $serializer;
 private CeremonyStepManagerFactory $factory;
 public array $config;
 public function __construct() {
  $this->config=require __DIR__.'/../config/webauthn.php';
  $manager=AttestationStatementSupportManager::create();
  $manager->add(NoneAttestationStatementSupport::create());
  $this->serializer=(new WebauthnSerializerFactory($manager))->create();
  $this->factory=new CeremonyStepManagerFactory();
  $this->factory->setAllowedOrigins([$this->config['origin']]);
  $this->factory->setAttestationStatementSupportManager($manager);
 }
 public function encode(object $value): string { return $this->serializer->serialize($value,'json'); }
 public function decode(string $value,string $class): object { return $this->serializer->deserialize($value,$class,'json'); }
 public function registration(array $user,array $ids): object {
  return PublicKeyCredentialCreationOptions::create(
   PublicKeyCredentialRpEntity::create($this->config['rp_name'],$this->config['rp_id']),
   PublicKeyCredentialUserEntity::create($user['username'],(string)$user['id'],$user['username']),
   random_bytes(32),
   [PublicKeyCredentialParameters::create('public-key',-7),PublicKeyCredentialParameters::create('public-key',-257)],
   AuthenticatorSelectionCriteria::create(null,'required','preferred'),
   'none',array_map(fn($id)=>PublicKeyCredentialDescriptor::create('public-key',$id),$ids),60000
  );
 }
 public function authentication(array $ids): object {
  return PublicKeyCredentialRequestOptions::create(random_bytes(32),$this->config['rp_id'],array_map(fn($id)=>PublicKeyCredentialDescriptor::create('public-key',$id),$ids),'required',60000);
 }
 public function verifyRegistration(PublicKeyCredential $credential,PublicKeyCredentialCreationOptions $options): CredentialRecord {
  if (!$credential->response instanceof AuthenticatorAttestationResponse) throw new RuntimeException('Wrong response type');
  return AuthenticatorAttestationResponseValidator::create($this->factory->creationCeremony())->check($credential->response,$options,$this->config['rp_id']);
 }
 public function verifyAuthentication(PublicKeyCredential $credential,CredentialRecord $record,PublicKeyCredentialRequestOptions $options,string $handle): CredentialRecord {
  if (!$credential->response instanceof AuthenticatorAssertionResponse || !hash_equals($record->publicKeyCredentialId,$credential->rawId)) throw new RuntimeException('Wrong credential');
  return AuthenticatorAssertionResponseValidator::create($this->factory->requestCeremony())->check($record,$credential->response,$options,$this->config['rp_id'],$handle);
 }
}

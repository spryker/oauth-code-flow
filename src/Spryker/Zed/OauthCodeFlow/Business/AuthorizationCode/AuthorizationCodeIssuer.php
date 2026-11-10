<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\OauthCodeFlow\Business\AuthorizationCode;

use DateInterval;
use DateTime;
use Generated\Shared\Transfer\ErrorTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionRequestTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionResponseTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeTransfer;
use League\OAuth2\Server\CryptTrait;
use Spryker\Shared\OauthCodeFlow\OauthCodeFlowConfig as OauthCodeFlowSharedConfig;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use Spryker\Zed\OauthCodeFlow\OauthCodeFlowConfig;
use Spryker\Zed\OauthCodeFlow\Persistence\OauthCodeFlowEntityManagerInterface;
use Spryker\Zed\OauthCodeFlow\Persistence\OauthCodeFlowRepositoryInterface;

class AuthorizationCodeIssuer implements AuthorizationCodeIssuerInterface
{
    use CryptTrait;
    use TransactionTrait;

    protected const string ERROR_CLIENT_ID_REQUIRED = 'oauth_code_flow.authorization_code.validation.client_id_required';

    protected const string ERROR_USER_IDENTIFIER_REQUIRED = 'oauth_code_flow.authorization_code.validation.user_identifier_required';

    protected const string ERROR_REQUEST_APPLICATION_REQUIRED = 'oauth_code_flow.authorization_code.validation.request_application_required';

    protected const string ERROR_CLIENT_NOT_FOUND = 'oauth_code_flow.authorization_code.validation.client_not_found';

    protected const int IDENTIFIER_BYTE_LENGTH = 40;

    protected const string DATE_TIME_FORMAT = 'Y-m-d H:i:s';

    public function __construct(
        protected OauthCodeFlowEntityManagerInterface $oauthCodeFlowEntityManager,
        protected OauthCodeFlowConfig $oauthCodeFlowConfig,
        protected OauthCodeFlowRepositoryInterface $oauthCodeFlowRepository
    ) {
        $this->setEncryptionKey($oauthCodeFlowConfig->getEncryptionKey());
    }

    public function createOauthAuthorizationCodeCollection(
        OauthAuthorizationCodeCollectionRequestTransfer $oauthAuthorizationCodeCollectionRequestTransfer
    ): OauthAuthorizationCodeCollectionResponseTransfer {
        $oauthAuthorizationCodeCollectionResponseTransfer = new OauthAuthorizationCodeCollectionResponseTransfer();
        $validOauthAuthorizationCodeTransfers = [];
        $existingClientIdentifiers = $this->getExistingClientIdentifiers($oauthAuthorizationCodeCollectionRequestTransfer);

        foreach ($oauthAuthorizationCodeCollectionRequestTransfer->getOauthAuthorizationCodes() as $index => $oauthAuthorizationCodeTransfer) {
            $errorMessages = $this->validateOauthAuthorizationCode($oauthAuthorizationCodeTransfer, $existingClientIdentifiers);

            foreach ($errorMessages as $errorMessage) {
                $oauthAuthorizationCodeCollectionResponseTransfer->addError(
                    (new ErrorTransfer())->setMessage($errorMessage)->setEntityIdentifier((string)$index),
                );
            }

            if ($errorMessages === []) {
                $validOauthAuthorizationCodeTransfers[] = $oauthAuthorizationCodeTransfer;
            }
        }

        if ($oauthAuthorizationCodeCollectionRequestTransfer->getIsTransactional() && $oauthAuthorizationCodeCollectionResponseTransfer->getErrors()->count() > 0) {
            return $oauthAuthorizationCodeCollectionResponseTransfer;
        }

        return $this->getTransactionHandler()->handleTransaction(function () use ($validOauthAuthorizationCodeTransfers, $oauthAuthorizationCodeCollectionResponseTransfer) {
            return $this->executeCreateOauthAuthorizationCodeCollectionTransaction($validOauthAuthorizationCodeTransfers, $oauthAuthorizationCodeCollectionResponseTransfer);
        });
    }

    /**
     * @param list<\Generated\Shared\Transfer\OauthAuthorizationCodeTransfer> $oauthAuthorizationCodeTransfers
     */
    protected function executeCreateOauthAuthorizationCodeCollectionTransaction(
        array $oauthAuthorizationCodeTransfers,
        OauthAuthorizationCodeCollectionResponseTransfer $oauthAuthorizationCodeCollectionResponseTransfer
    ): OauthAuthorizationCodeCollectionResponseTransfer {
        $expiresAt = (new DateTime())->add(new DateInterval($this->oauthCodeFlowConfig->getAuthCodeTTL()));
        /** @var int<1, max> $identifierByteLength */
        $identifierByteLength = static::IDENTIFIER_BYTE_LENGTH;

        foreach ($oauthAuthorizationCodeTransfers as $oauthAuthorizationCodeTransfer) {
            $oauthAuthorizationCodeTransfer
                ->setIdentifier(bin2hex(random_bytes($identifierByteLength)))
                ->setExpiresAt($expiresAt->format(static::DATE_TIME_FORMAT));

            $oauthAuthorizationCodeTransfer = $this->oauthCodeFlowEntityManager->createOauthAuthorizationCode($oauthAuthorizationCodeTransfer);
            $oauthAuthorizationCodeTransfer->setCode(
                $this->encrypt(json_encode($this->buildPayload($oauthAuthorizationCodeTransfer, $expiresAt), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)),
            );

            $oauthAuthorizationCodeCollectionResponseTransfer->addOauthAuthorizationCode($oauthAuthorizationCodeTransfer);
        }

        return $oauthAuthorizationCodeCollectionResponseTransfer;
    }

    /**
     * @return array<string, int>
     */
    protected function getExistingClientIdentifiers(
        OauthAuthorizationCodeCollectionRequestTransfer $oauthAuthorizationCodeCollectionRequestTransfer
    ): array {
        $clientIdentifiers = [];

        foreach ($oauthAuthorizationCodeCollectionRequestTransfer->getOauthAuthorizationCodes() as $oauthAuthorizationCodeTransfer) {
            $clientIdentifier = (string)$oauthAuthorizationCodeTransfer->getClientId();

            if ($clientIdentifier !== '') {
                $clientIdentifiers[] = $clientIdentifier;
            }
        }

        if ($clientIdentifiers === []) {
            return [];
        }

        return array_flip($this->oauthCodeFlowRepository->getOauthClientIdentifiers(array_values(array_unique($clientIdentifiers))));
    }

    /**
     * @param array<string, int> $existingClientIdentifiers
     *
     * @return list<string>
     */
    protected function validateOauthAuthorizationCode(
        OauthAuthorizationCodeTransfer $oauthAuthorizationCodeTransfer,
        array $existingClientIdentifiers
    ): array {
        $errorMessages = [];

        if ((string)$oauthAuthorizationCodeTransfer->getClientId() === '') {
            $errorMessages[] = static::ERROR_CLIENT_ID_REQUIRED;
        } elseif (!isset($existingClientIdentifiers[$oauthAuthorizationCodeTransfer->getClientIdOrFail()])) {
            $errorMessages[] = static::ERROR_CLIENT_NOT_FOUND;
        }

        if ((string)$oauthAuthorizationCodeTransfer->getUserIdentifier() === '') {
            $errorMessages[] = static::ERROR_USER_IDENTIFIER_REQUIRED;
        }

        if ((string)$oauthAuthorizationCodeTransfer->getRequestApplication() === '') {
            $errorMessages[] = static::ERROR_REQUEST_APPLICATION_REQUIRED;
        }

        return $errorMessages;
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildPayload(OauthAuthorizationCodeTransfer $oauthAuthorizationCodeTransfer, DateTime $expiresAt): array
    {
        return array_merge($oauthAuthorizationCodeTransfer->getPayloadExtension(), [
            OauthCodeFlowSharedConfig::PAYLOAD_KEY_CLIENT_ID => $oauthAuthorizationCodeTransfer->getClientIdOrFail(),
            OauthCodeFlowSharedConfig::PAYLOAD_KEY_REDIRECT_URI => $oauthAuthorizationCodeTransfer->getRedirectUri(),
            OauthCodeFlowSharedConfig::PAYLOAD_KEY_AUTH_CODE_ID => $oauthAuthorizationCodeTransfer->getIdentifierOrFail(),
            OauthCodeFlowSharedConfig::PAYLOAD_KEY_SCOPES => array_values($oauthAuthorizationCodeTransfer->getScopes()),
            OauthCodeFlowSharedConfig::PAYLOAD_KEY_USER_ID => $oauthAuthorizationCodeTransfer->getUserIdentifierOrFail(),
            OauthCodeFlowSharedConfig::PAYLOAD_KEY_EXPIRE_TIME => $expiresAt->getTimestamp(),
            OauthCodeFlowSharedConfig::PAYLOAD_KEY_CODE_CHALLENGE => $oauthAuthorizationCodeTransfer->getCodeChallenge(),
            OauthCodeFlowSharedConfig::PAYLOAD_KEY_CODE_CHALLENGE_METHOD => $oauthAuthorizationCodeTransfer->getCodeChallengeMethod(),
            OauthCodeFlowSharedConfig::PAYLOAD_KEY_APPLICATION_CONTEXT => $oauthAuthorizationCodeTransfer->getRequestApplicationOrFail(),
        ]);
    }
}

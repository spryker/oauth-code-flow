<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\OauthCodeFlow\Persistence\Propel\Mapper;

use Generated\Shared\Transfer\AuthCodeTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeTransfer;
use Orm\Zed\OauthCodeFlow\Persistence\SpyOauthCodeFlowAuthCode;

class AuthCodeMapper
{
    protected const string DATE_TIME_FORMAT = 'Y-m-d H:i:s';

    public function mapAuthCodeEntityToAuthCodeTransfer(
        SpyOauthCodeFlowAuthCode $authCodeEntity,
        AuthCodeTransfer $authCodeTransfer
    ): AuthCodeTransfer {
        $authCodeTransfer->fromArray($authCodeEntity->toArray(), true);

        /** @var string $expirityDate */
        $expirityDate = $authCodeEntity->getExpirityDate();
        $authCodeTransfer->setExpiresAt($expirityDate);

        return $authCodeTransfer;
    }

    public function mapOauthAuthorizationCodeTransferToAuthCodeEntity(
        OauthAuthorizationCodeTransfer $oauthAuthorizationCodeTransfer,
        SpyOauthCodeFlowAuthCode $authCodeEntity
    ): SpyOauthCodeFlowAuthCode {
        return $authCodeEntity
            ->setIdentifier($oauthAuthorizationCodeTransfer->getIdentifierOrFail())
            ->setFkOauthClient($oauthAuthorizationCodeTransfer->getClientIdOrFail())
            ->setRedirectUri($oauthAuthorizationCodeTransfer->getRedirectUri())
            ->setScopes(json_encode(array_values($oauthAuthorizationCodeTransfer->getScopes()), JSON_THROW_ON_ERROR))
            ->setUserIdentifier($oauthAuthorizationCodeTransfer->getUserIdentifierOrFail())
            ->setExpirityDate($oauthAuthorizationCodeTransfer->getExpiresAtOrFail());
    }

    public function mapAuthCodeEntityToOauthAuthorizationCodeTransfer(
        SpyOauthCodeFlowAuthCode $authCodeEntity,
        OauthAuthorizationCodeTransfer $oauthAuthorizationCodeTransfer
    ): OauthAuthorizationCodeTransfer {
        /** @var string $expiresAt */
        $expiresAt = $authCodeEntity->getExpirityDate(static::DATE_TIME_FORMAT);

        return $oauthAuthorizationCodeTransfer
            ->setIdentifier($authCodeEntity->getIdentifier())
            ->setClientId($authCodeEntity->getFkOauthClient())
            ->setRedirectUri($authCodeEntity->getRedirectUri())
            ->setScopes($this->decodeScopes($authCodeEntity->getScopes()))
            ->setUserIdentifier($authCodeEntity->getUserIdentifier())
            ->setExpiresAt($expiresAt);
    }

    /**
     * @return list<string>
     */
    protected function decodeScopes(?string $encodedScopes): array
    {
        if ($encodedScopes === null || $encodedScopes === '') {
            return [];
        }

        return array_values(json_decode($encodedScopes, true, 512, JSON_THROW_ON_ERROR));
    }
}

<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\OauthCodeFlow\Helper;

use Codeception\Module;
use DateTime;
use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use League\OAuth2\Server\CryptTrait;
use Orm\Zed\Oauth\Persistence\SpyOauthClient;
use Orm\Zed\OauthCodeFlow\Persistence\SpyOauthCodeFlowAuthCode;
use Orm\Zed\OauthCodeFlow\Persistence\SpyOauthCodeFlowAuthCodeQuery;
use Spryker\Zed\OauthCodeFlow\OauthCodeFlowConfig;

class OauthCodeFlowHelper extends Module
{
    public const string GLUE_STOREFRONT_API_APPLICATION = 'GLUE_STOREFRONT_API_APPLICATION';

    public const string REDIRECT_URI = 'https://client.example/callback';

    // The S256 pair of RFC 7636 appendix B.
    public const string CODE_CHALLENGE = 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM';

    public const string CODE_VERIFIER = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';

    public const string CODE_CHALLENGE_METHOD_S256 = 'S256';

    public const string USER_IDENTIFIER = '{"customer_reference":"DE--oauth-code-flow-test","id_customer":1}';

    public function haveOauthClient(): string
    {
        $clientIdentifier = sprintf('code-flow-%s', uniqid());

        (new SpyOauthClient())
            ->setIdentifier($clientIdentifier)
            ->setName('Code flow test client')
            ->setRedirectUri(static::REDIRECT_URI)
            ->setIsConfidential(false)
            ->save();

        return $clientIdentifier;
    }

    /**
     * @param array<string, mixed> $override
     */
    public function buildOauthAuthorizationCode(string $clientIdentifier, array $override = []): OauthAuthorizationCodeTransfer
    {
        return (new OauthAuthorizationCodeTransfer())->fromArray(array_merge([
            OauthAuthorizationCodeTransfer::CLIENT_ID => $clientIdentifier,
            OauthAuthorizationCodeTransfer::REDIRECT_URI => static::REDIRECT_URI,
            OauthAuthorizationCodeTransfer::USER_IDENTIFIER => static::USER_IDENTIFIER,
            OauthAuthorizationCodeTransfer::SCOPES => ['customer'],
            OauthAuthorizationCodeTransfer::CODE_CHALLENGE => static::CODE_CHALLENGE,
            OauthAuthorizationCodeTransfer::CODE_CHALLENGE_METHOD => static::CODE_CHALLENGE_METHOD_S256,
            OauthAuthorizationCodeTransfer::REQUEST_APPLICATION => static::GLUE_STOREFRONT_API_APPLICATION,
        ], $override));
    }

    public function buildAuthorizationCodeOauthRequest(OauthAuthorizationCodeTransfer $oauthAuthorizationCodeTransfer): OauthRequestTransfer
    {
        return (new OauthRequestTransfer())
            ->setGrantType(OauthCodeFlowConfig::GRANT_TYPE_AUTHORIZATION_CODE)
            ->setClientId($oauthAuthorizationCodeTransfer->getClientIdOrFail())
            ->setCode($oauthAuthorizationCodeTransfer->getCodeOrFail())
            ->setCodeVerifier(static::CODE_VERIFIER)
            ->setRedirectUri($oauthAuthorizationCodeTransfer->getRedirectUri())
            ->setGlueAuthenticationRequestContext(
                (new GlueAuthenticationRequestContextTransfer())->setRequestApplication($oauthAuthorizationCodeTransfer->getRequestApplicationOrFail()),
            );
    }

    public function findAuthCodeEntityByIdentifier(string $identifier): ?SpyOauthCodeFlowAuthCode
    {
        return SpyOauthCodeFlowAuthCodeQuery::create()->findOneByIdentifier($identifier);
    }

    public function expireAuthCode(string $identifier): void
    {
        SpyOauthCodeFlowAuthCodeQuery::create()
            ->filterByIdentifier($identifier)
            ->update(['ExpirityDate' => (new DateTime('-1 hour'))->format('Y-m-d H:i:s')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function decryptAuthorizationCode(string $code): array
    {
        $decrypter = new class ((new OauthCodeFlowConfig())->getEncryptionKey()) {
            use CryptTrait;

            public function __construct(string $encryptionKey)
            {
                $this->setEncryptionKey($encryptionKey);
            }

            public function decryptCode(string $code): string
            {
                return $this->decrypt($code);
            }
        };

        return json_decode($decrypter->decryptCode($code), true, 512, JSON_THROW_ON_ERROR);
    }
}

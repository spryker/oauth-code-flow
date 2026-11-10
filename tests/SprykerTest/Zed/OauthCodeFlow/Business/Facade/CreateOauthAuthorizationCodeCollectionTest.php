<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\OauthCodeFlow\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionRequestTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeTransfer;
use Spryker\Zed\Oauth\OauthDependencyProvider;
use Spryker\Zed\OauthCodeFlow\Communication\Plugin\Oauth\CustomerAuthCodeOauthRequestGrantTypeConfigurationProviderPlugin;
use SprykerTest\Zed\OauthCodeFlow\Helper\OauthCodeFlowHelper;
use SprykerTest\Zed\OauthCodeFlow\OauthCodeFlowBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group OauthCodeFlow
 * @group Business
 * @group Facade
 * @group CreateOauthAuthorizationCodeCollectionTest
 * Add your own group annotations below this line
 */
class CreateOauthAuthorizationCodeCollectionTest extends Unit
{
    /**
     * @uses \Spryker\Zed\OauthCodeFlow\Business\AuthorizationCode\AuthorizationCodeIssuer::ERROR_CLIENT_ID_REQUIRED
     */
    protected const string ERROR_CLIENT_ID_REQUIRED = 'oauth_code_flow.authorization_code.validation.client_id_required';

    /**
     * @uses \Spryker\Zed\OauthCodeFlow\Business\AuthorizationCode\AuthorizationCodeIssuer::ERROR_USER_IDENTIFIER_REQUIRED
     */
    protected const string ERROR_USER_IDENTIFIER_REQUIRED = 'oauth_code_flow.authorization_code.validation.user_identifier_required';

    /**
     * @uses \Spryker\Zed\OauthCodeFlow\Business\AuthorizationCode\AuthorizationCodeIssuer::ERROR_REQUEST_APPLICATION_REQUIRED
     */
    protected const string ERROR_REQUEST_APPLICATION_REQUIRED = 'oauth_code_flow.authorization_code.validation.request_application_required';

    /**
     * @uses \Spryker\Zed\OauthCodeFlow\Business\AuthorizationCode\AuthorizationCodeIssuer::ERROR_CLIENT_NOT_FOUND
     */
    protected const string ERROR_CLIENT_NOT_FOUND = 'oauth_code_flow.authorization_code.validation.client_not_found';

    protected OauthCodeFlowBusinessTester $tester;

    public function testGivenValidAuthorizationCodeWhenCreatedThenItIsPersisted(): void
    {
        // Arrange
        $oauthAuthorizationCodeTransfer = $this->tester->buildOauthAuthorizationCode($this->tester->haveOauthClient());

        // Act
        $responseTransfer = $this->tester->getFacade()->createOauthAuthorizationCodeCollection(
            $this->buildRequest([$oauthAuthorizationCodeTransfer], true),
        );

        // Assert
        $this->assertCount(0, $responseTransfer->getErrors());
        $createdOauthAuthorizationCodeTransfer = $responseTransfer->getOauthAuthorizationCodes()->offsetGet(0);
        $this->assertNotNull($this->tester->findAuthCodeEntityByIdentifier($createdOauthAuthorizationCodeTransfer->getIdentifierOrFail()));
    }

    public function testGivenValidAuthorizationCodeWhenCreatedThenTheReturnedCodeCarriesTheBindingsInItsEncryptedPayload(): void
    {
        // Arrange
        $oauthAuthorizationCodeTransfer = $this->tester->buildOauthAuthorizationCode($this->tester->haveOauthClient());

        // Act
        $responseTransfer = $this->tester->getFacade()->createOauthAuthorizationCodeCollection(
            $this->buildRequest([$oauthAuthorizationCodeTransfer], true),
        );

        // Assert
        $createdOauthAuthorizationCodeTransfer = $responseTransfer->getOauthAuthorizationCodes()->offsetGet(0);
        $payload = $this->tester->decryptAuthorizationCode($createdOauthAuthorizationCodeTransfer->getCodeOrFail());
        $this->assertSame($createdOauthAuthorizationCodeTransfer->getIdentifier(), $payload['auth_code_id']);
        $this->assertSame($oauthAuthorizationCodeTransfer->getClientId(), $payload['client_id']);
        $this->assertSame(OauthCodeFlowHelper::REDIRECT_URI, $payload['redirect_uri']);
        $this->assertSame(['customer'], $payload['scopes']);
        $this->assertSame(OauthCodeFlowHelper::USER_IDENTIFIER, $payload['user_id']);
        $this->assertSame(OauthCodeFlowHelper::CODE_CHALLENGE, $payload['code_challenge']);
        $this->assertSame(OauthCodeFlowHelper::CODE_CHALLENGE_METHOD_S256, $payload['code_challenge_method']);
        $this->assertSame(OauthCodeFlowHelper::GLUE_STOREFRONT_API_APPLICATION, $payload['applicationContext']);
        $this->assertGreaterThan(time(), $payload['expire_time']);
    }

    public function testGivenPayloadExtensionWhenCreatedThenItIsAddedWithoutOverridingCoreKeys(): void
    {
        // Arrange
        $oauthAuthorizationCodeTransfer = $this->tester->buildOauthAuthorizationCode($this->tester->haveOauthClient(), [
            OauthAuthorizationCodeTransfer::PAYLOAD_EXTENSION => ['resource' => 'https://api.shop.test/resource', 'client_id' => 'forged-client'],
        ]);

        // Act
        $responseTransfer = $this->tester->getFacade()->createOauthAuthorizationCodeCollection(
            $this->buildRequest([$oauthAuthorizationCodeTransfer], true),
        );

        // Assert
        $payload = $this->tester->decryptAuthorizationCode($responseTransfer->getOauthAuthorizationCodes()->offsetGet(0)->getCodeOrFail());
        $this->assertSame('https://api.shop.test/resource', $payload['resource']);
        $this->assertSame($oauthAuthorizationCodeTransfer->getClientId(), $payload['client_id']);
    }

    public function testGivenCreatedAuthorizationCodeWhenRedeemedByTheAuthorizationCodeGrantThenAccessTokenIsIssuedAndCodeIsConsumed(): void
    {
        // Arrange
        $this->tester->setDependency(
            OauthDependencyProvider::PLUGINS_OAUTH_REQUEST_GRANT_TYPE_CONFIGURATION_PROVIDER,
            [new CustomerAuthCodeOauthRequestGrantTypeConfigurationProviderPlugin()],
        );
        $oauthAuthorizationCodeTransfer = $this->createOauthAuthorizationCode();

        // Act
        $oauthResponseTransfer = $this->tester->getLocator()->oauth()->facade()->processAccessTokenRequest(
            $this->tester->buildAuthorizationCodeOauthRequest($oauthAuthorizationCodeTransfer),
        );

        // Assert
        $this->assertTrue($oauthResponseTransfer->getIsValid(), (string)$oauthResponseTransfer->getError()?->getMessage());
        $this->assertNotEmpty($oauthResponseTransfer->getAccessToken());
        $this->assertNull($this->tester->findAuthCodeEntityByIdentifier($oauthAuthorizationCodeTransfer->getIdentifierOrFail()));
    }

    public function testGivenCreatedAuthorizationCodeWhenRedeemedTwiceThenSecondRedemptionIsInvalid(): void
    {
        // Arrange
        $this->tester->setDependency(
            OauthDependencyProvider::PLUGINS_OAUTH_REQUEST_GRANT_TYPE_CONFIGURATION_PROVIDER,
            [new CustomerAuthCodeOauthRequestGrantTypeConfigurationProviderPlugin()],
        );
        $oauthAuthorizationCodeTransfer = $this->createOauthAuthorizationCode();
        $oauthRequestTransfer = $this->tester->buildAuthorizationCodeOauthRequest($oauthAuthorizationCodeTransfer);
        $oauthFacade = $this->tester->getLocator()->oauth()->facade();
        $oauthFacade->processAccessTokenRequest($oauthRequestTransfer);

        // Act
        $oauthResponseTransfer = $oauthFacade->processAccessTokenRequest($oauthRequestTransfer);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
    }

    public function testGivenCreatedAuthorizationCodeWhenRedeemedByAnotherApplicationThenRedemptionIsInvalidAndCodeIsKept(): void
    {
        // Arrange
        $this->tester->setDependency(
            OauthDependencyProvider::PLUGINS_OAUTH_REQUEST_GRANT_TYPE_CONFIGURATION_PROVIDER,
            [new CustomerAuthCodeOauthRequestGrantTypeConfigurationProviderPlugin()],
        );
        $oauthAuthorizationCodeTransfer = $this->createOauthAuthorizationCode([
            OauthAuthorizationCodeTransfer::REQUEST_APPLICATION => 'EXAMPLE_API_APPLICATION',
        ]);
        $oauthRequestTransfer = $this->tester->buildAuthorizationCodeOauthRequest($oauthAuthorizationCodeTransfer);
        $oauthRequestTransfer->getGlueAuthenticationRequestContextOrFail()->setRequestApplication(OauthCodeFlowHelper::GLUE_STOREFRONT_API_APPLICATION);

        // Act
        $oauthResponseTransfer = $this->tester->getLocator()->oauth()->facade()->processAccessTokenRequest($oauthRequestTransfer);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
        $this->assertNotNull($this->tester->findAuthCodeEntityByIdentifier($oauthAuthorizationCodeTransfer->getIdentifierOrFail()));
    }

    public function testGivenAuthorizationCodeWithMissingFieldsWhenCreatedThenOneErrorPerMissingFieldIsReturned(): void
    {
        // Arrange
        $oauthAuthorizationCodeTransfer = $this->tester->buildOauthAuthorizationCode('', [
            OauthAuthorizationCodeTransfer::USER_IDENTIFIER => null,
            OauthAuthorizationCodeTransfer::REQUEST_APPLICATION => null,
        ]);

        // Act
        $responseTransfer = $this->tester->getFacade()->createOauthAuthorizationCodeCollection(
            $this->buildRequest([$oauthAuthorizationCodeTransfer], true),
        );

        // Assert
        $errorMessages = [];

        foreach ($responseTransfer->getErrors() as $errorTransfer) {
            $this->assertSame('0', $errorTransfer->getEntityIdentifier());
            $errorMessages[] = $errorTransfer->getMessage();
        }

        $this->assertSame([static::ERROR_CLIENT_ID_REQUIRED, static::ERROR_USER_IDENTIFIER_REQUIRED, static::ERROR_REQUEST_APPLICATION_REQUIRED], $errorMessages);
        $this->assertCount(0, $responseTransfer->getOauthAuthorizationCodes());
    }

    public function testGivenTransactionalRequestWithAnInvalidItemWhenCreatedThenNothingIsPersisted(): void
    {
        // Arrange
        $clientIdentifier = $this->tester->haveOauthClient();
        $validOauthAuthorizationCodeTransfer = $this->tester->buildOauthAuthorizationCode($clientIdentifier);
        $invalidOauthAuthorizationCodeTransfer = $this->tester->buildOauthAuthorizationCode($clientIdentifier, [
            OauthAuthorizationCodeTransfer::USER_IDENTIFIER => null,
        ]);

        // Act
        $responseTransfer = $this->tester->getFacade()->createOauthAuthorizationCodeCollection(
            $this->buildRequest([$validOauthAuthorizationCodeTransfer, $invalidOauthAuthorizationCodeTransfer], true),
        );

        // Assert
        $this->assertCount(0, $responseTransfer->getOauthAuthorizationCodes());
        $this->assertNull($validOauthAuthorizationCodeTransfer->getIdentifier());
        $this->assertSame('1', $responseTransfer->getErrors()->offsetGet(0)->getEntityIdentifier());
    }

    public function testGivenNonTransactionalRequestWithAnInvalidItemWhenCreatedThenValidItemsArePersisted(): void
    {
        // Arrange
        $clientIdentifier = $this->tester->haveOauthClient();
        $invalidOauthAuthorizationCodeTransfer = $this->tester->buildOauthAuthorizationCode($clientIdentifier, [
            OauthAuthorizationCodeTransfer::REQUEST_APPLICATION => null,
        ]);
        $validOauthAuthorizationCodeTransfer = $this->tester->buildOauthAuthorizationCode($clientIdentifier);

        // Act
        $responseTransfer = $this->tester->getFacade()->createOauthAuthorizationCodeCollection(
            $this->buildRequest([$invalidOauthAuthorizationCodeTransfer, $validOauthAuthorizationCodeTransfer], false),
        );

        // Assert
        $this->assertCount(1, $responseTransfer->getOauthAuthorizationCodes());
        $this->assertSame('0', $responseTransfer->getErrors()->offsetGet(0)->getEntityIdentifier());
        $this->assertNotNull($this->tester->findAuthCodeEntityByIdentifier($validOauthAuthorizationCodeTransfer->getIdentifierOrFail()));
    }

    public function testGivenUnknownClientWhenCreatedNonTransactionallyThenErrorIsReturnedAndNothingIsPersisted(): void
    {
        // Arrange
        $oauthAuthorizationCodeTransfer = $this->tester->buildOauthAuthorizationCode('unknown-client-identifier');

        // Act
        $responseTransfer = $this->tester->getFacade()->createOauthAuthorizationCodeCollection(
            $this->buildRequest([$oauthAuthorizationCodeTransfer], false),
        );

        // Assert
        $this->assertCount(1, $responseTransfer->getErrors());
        $this->assertSame(static::ERROR_CLIENT_NOT_FOUND, $responseTransfer->getErrors()->offsetGet(0)->getMessage());
        $this->assertSame('0', $responseTransfer->getErrors()->offsetGet(0)->getEntityIdentifier());
        $this->assertCount(0, $responseTransfer->getOauthAuthorizationCodes());
        $this->assertNull($oauthAuthorizationCodeTransfer->getIdentifier());
    }

    /**
     * @param array<string, mixed> $override
     */
    protected function createOauthAuthorizationCode(array $override = []): OauthAuthorizationCodeTransfer
    {
        $responseTransfer = $this->tester->getFacade()->createOauthAuthorizationCodeCollection(
            $this->buildRequest([$this->tester->buildOauthAuthorizationCode($this->tester->haveOauthClient(), $override)], true),
        );

        return $responseTransfer->getOauthAuthorizationCodes()->offsetGet(0);
    }

    /**
     * @param list<\Generated\Shared\Transfer\OauthAuthorizationCodeTransfer> $oauthAuthorizationCodeTransfers
     */
    protected function buildRequest(array $oauthAuthorizationCodeTransfers, bool $isTransactional): OauthAuthorizationCodeCollectionRequestTransfer
    {
        $requestTransfer = (new OauthAuthorizationCodeCollectionRequestTransfer())->setIsTransactional($isTransactional);

        foreach ($oauthAuthorizationCodeTransfers as $oauthAuthorizationCodeTransfer) {
            $requestTransfer->addOauthAuthorizationCode($oauthAuthorizationCodeTransfer);
        }

        return $requestTransfer;
    }
}

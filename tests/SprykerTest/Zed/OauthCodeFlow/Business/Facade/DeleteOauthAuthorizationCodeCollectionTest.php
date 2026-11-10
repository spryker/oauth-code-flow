<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\OauthCodeFlow\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionDeleteCriteriaTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionRequestTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeConditionsTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeTransfer;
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
 * @group DeleteOauthAuthorizationCodeCollectionTest
 * Add your own group annotations below this line
 */
class DeleteOauthAuthorizationCodeCollectionTest extends Unit
{
    protected OauthCodeFlowBusinessTester $tester;

    public function testGivenExistingAuthorizationCodeWhenDeletedThenItIsReturnedWithItsDataAndRemoved(): void
    {
        // Arrange
        $oauthAuthorizationCodeTransfer = $this->createOauthAuthorizationCode();

        // Act
        $responseTransfer = $this->tester->getFacade()->deleteOauthAuthorizationCodeCollection(
            (new OauthAuthorizationCodeCollectionDeleteCriteriaTransfer())->setOauthAuthorizationCodeConditions(
                (new OauthAuthorizationCodeConditionsTransfer())->addIdentifier($oauthAuthorizationCodeTransfer->getIdentifierOrFail()),
            ),
        );

        // Assert
        $this->assertCount(1, $responseTransfer->getOauthAuthorizationCodes());
        $consumedOauthAuthorizationCodeTransfer = $responseTransfer->getOauthAuthorizationCodes()->offsetGet(0);
        $this->assertSame($oauthAuthorizationCodeTransfer->getIdentifier(), $consumedOauthAuthorizationCodeTransfer->getIdentifier());
        $this->assertSame($oauthAuthorizationCodeTransfer->getClientId(), $consumedOauthAuthorizationCodeTransfer->getClientId());
        $this->assertSame(OauthCodeFlowHelper::REDIRECT_URI, $consumedOauthAuthorizationCodeTransfer->getRedirectUri());
        $this->assertSame(['customer'], $consumedOauthAuthorizationCodeTransfer->getScopes());
        $this->assertSame(OauthCodeFlowHelper::USER_IDENTIFIER, $consumedOauthAuthorizationCodeTransfer->getUserIdentifier());
        $this->assertSame($oauthAuthorizationCodeTransfer->getExpiresAt(), $consumedOauthAuthorizationCodeTransfer->getExpiresAt());
        $this->assertNull($consumedOauthAuthorizationCodeTransfer->getCode());
        $this->assertNull($this->tester->findAuthCodeEntityByIdentifier($oauthAuthorizationCodeTransfer->getIdentifierOrFail()));
    }

    public function testGivenOneAuthorizationCodeWhenDeletedTwiceThenOnlyTheFirstDeletionReturnsIt(): void
    {
        // Arrange
        $oauthAuthorizationCodeTransfer = $this->createOauthAuthorizationCode();
        $deleteCriteriaTransfer = (new OauthAuthorizationCodeCollectionDeleteCriteriaTransfer())->setOauthAuthorizationCodeConditions(
            (new OauthAuthorizationCodeConditionsTransfer())->addIdentifier($oauthAuthorizationCodeTransfer->getIdentifierOrFail()),
        );

        // Act
        $firstResponseTransfer = $this->tester->getFacade()->deleteOauthAuthorizationCodeCollection($deleteCriteriaTransfer);
        $secondResponseTransfer = $this->tester->getFacade()->deleteOauthAuthorizationCodeCollection($deleteCriteriaTransfer);

        // Assert
        $this->assertCount(1, $firstResponseTransfer->getOauthAuthorizationCodes());
        $this->assertCount(0, $secondResponseTransfer->getOauthAuthorizationCodes());
    }

    public function testGivenAnExpiredAuthorizationCodeWhenDeletedThenItIsRemovedAndNotReturned(): void
    {
        // Arrange
        $oauthAuthorizationCodeTransfer = $this->createOauthAuthorizationCode();
        $this->tester->expireAuthCode($oauthAuthorizationCodeTransfer->getIdentifierOrFail());

        // Act
        $responseTransfer = $this->tester->getFacade()->deleteOauthAuthorizationCodeCollection(
            (new OauthAuthorizationCodeCollectionDeleteCriteriaTransfer())->setOauthAuthorizationCodeConditions(
                (new OauthAuthorizationCodeConditionsTransfer())->addIdentifier($oauthAuthorizationCodeTransfer->getIdentifierOrFail()),
            ),
        );

        // Assert
        $this->assertCount(0, $responseTransfer->getOauthAuthorizationCodes());
        $this->assertNull($this->tester->findAuthCodeEntityByIdentifier($oauthAuthorizationCodeTransfer->getIdentifierOrFail()));
    }

    public function testGivenUnknownIdentifierWhenDeletedThenNothingIsReturned(): void
    {
        // Act
        $responseTransfer = $this->tester->getFacade()->deleteOauthAuthorizationCodeCollection(
            (new OauthAuthorizationCodeCollectionDeleteCriteriaTransfer())->setOauthAuthorizationCodeConditions(
                (new OauthAuthorizationCodeConditionsTransfer())->addIdentifier('unknown-auth-code'),
            ),
        );

        // Assert
        $this->assertCount(0, $responseTransfer->getOauthAuthorizationCodes());
    }

    public function testGivenEmptyCriteriaWhenDeletedThenNothingIsReturnedAndCodeIsKept(): void
    {
        // Arrange
        $oauthAuthorizationCodeTransfer = $this->createOauthAuthorizationCode();

        // Act
        $responseTransfer = $this->tester->getFacade()->deleteOauthAuthorizationCodeCollection(new OauthAuthorizationCodeCollectionDeleteCriteriaTransfer());

        // Assert
        $this->assertCount(0, $responseTransfer->getOauthAuthorizationCodes());
        $this->assertNotNull($this->tester->findAuthCodeEntityByIdentifier($oauthAuthorizationCodeTransfer->getIdentifierOrFail()));
    }

    public function testGivenTwoAuthorizationCodesWhenOneIsDeletedThenTheOtherIsKept(): void
    {
        // Arrange
        $consumedOauthAuthorizationCodeTransfer = $this->createOauthAuthorizationCode();
        $untouchedOauthAuthorizationCodeTransfer = $this->createOauthAuthorizationCode();

        // Act
        $this->tester->getFacade()->deleteOauthAuthorizationCodeCollection(
            (new OauthAuthorizationCodeCollectionDeleteCriteriaTransfer())->setOauthAuthorizationCodeConditions(
                (new OauthAuthorizationCodeConditionsTransfer())->addIdentifier($consumedOauthAuthorizationCodeTransfer->getIdentifierOrFail()),
            ),
        );

        // Assert
        $this->assertNotNull($this->tester->findAuthCodeEntityByIdentifier($untouchedOauthAuthorizationCodeTransfer->getIdentifierOrFail()));
    }

    protected function createOauthAuthorizationCode(): OauthAuthorizationCodeTransfer
    {
        $responseTransfer = $this->tester->getFacade()->createOauthAuthorizationCodeCollection(
            (new OauthAuthorizationCodeCollectionRequestTransfer())
                ->setIsTransactional(true)
                ->addOauthAuthorizationCode($this->tester->buildOauthAuthorizationCode($this->tester->haveOauthClient())),
        );

        return $responseTransfer->getOauthAuthorizationCodes()->offsetGet(0);
    }
}

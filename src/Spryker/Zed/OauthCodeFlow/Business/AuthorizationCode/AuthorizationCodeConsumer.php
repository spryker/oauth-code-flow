<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\OauthCodeFlow\Business\AuthorizationCode;

use DateTime;
use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionDeleteCriteriaTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionResponseTransfer;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use Spryker\Zed\OauthCodeFlow\Persistence\OauthCodeFlowEntityManagerInterface;
use Spryker\Zed\OauthCodeFlow\Persistence\OauthCodeFlowRepositoryInterface;

class AuthorizationCodeConsumer implements AuthorizationCodeConsumerInterface
{
    use TransactionTrait;

    public function __construct(
        protected OauthCodeFlowRepositoryInterface $oauthCodeFlowRepository,
        protected OauthCodeFlowEntityManagerInterface $oauthCodeFlowEntityManager
    ) {
    }

    public function deleteOauthAuthorizationCodeCollection(
        OauthAuthorizationCodeCollectionDeleteCriteriaTransfer $oauthAuthorizationCodeCollectionDeleteCriteriaTransfer
    ): OauthAuthorizationCodeCollectionResponseTransfer {
        $oauthAuthorizationCodeCollectionResponseTransfer = new OauthAuthorizationCodeCollectionResponseTransfer();
        $identifiers = array_values(array_unique($oauthAuthorizationCodeCollectionDeleteCriteriaTransfer->getOauthAuthorizationCodeConditions()?->getIdentifiers() ?? []));

        if ($identifiers === []) {
            return $oauthAuthorizationCodeCollectionResponseTransfer;
        }

        return $this->getTransactionHandler()->handleTransaction(function () use ($identifiers, $oauthAuthorizationCodeCollectionResponseTransfer) {
            return $this->executeDeleteOauthAuthorizationCodeCollectionTransaction($identifiers, $oauthAuthorizationCodeCollectionResponseTransfer);
        });
    }

    /**
     * @param list<string> $identifiers
     */
    protected function executeDeleteOauthAuthorizationCodeCollectionTransaction(
        array $identifiers,
        OauthAuthorizationCodeCollectionResponseTransfer $oauthAuthorizationCodeCollectionResponseTransfer
    ): OauthAuthorizationCodeCollectionResponseTransfer {
        foreach ($this->oauthCodeFlowRepository->getOauthAuthorizationCodesByIdentifiers($identifiers) as $oauthAuthorizationCodeTransfer) {
            // The read above can be shared by concurrent redemptions; only the delete decides which of them consumed the code.
            if (!$this->oauthCodeFlowEntityManager->deleteOauthAuthorizationCodeByIdentifier($oauthAuthorizationCodeTransfer->getIdentifierOrFail())) {
                continue;
            }

            if (new DateTime($oauthAuthorizationCodeTransfer->getExpiresAtOrFail()) <= new DateTime()) {
                continue;
            }

            $oauthAuthorizationCodeCollectionResponseTransfer->addOauthAuthorizationCode($oauthAuthorizationCodeTransfer);
        }

        return $oauthAuthorizationCodeCollectionResponseTransfer;
    }
}

<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\OauthCodeFlow\Persistence;

use Generated\Shared\Transfer\OauthAuthorizationCodeTransfer;
use Orm\Zed\OauthCodeFlow\Persistence\SpyOauthCodeFlowAuthCode;
use Spryker\Zed\Kernel\Persistence\AbstractEntityManager;

/**
 * @method \Spryker\Zed\OauthCodeFlow\Persistence\OauthCodeFlowPersistenceFactory getFactory()
 */
class OauthCodeFlowEntityManager extends AbstractEntityManager implements OauthCodeFlowEntityManagerInterface
{
    public function deleteAuthCodeByIdentifier(string $identifier): void
    {
        /** @var \Orm\Zed\OauthCodeFlow\Persistence\SpyOauthCodeFlowAuthCode|null $oauthAuthCodeEntity */
        $oauthAuthCodeEntity = $this->getFactory()
            ->createAuthCodeQuery()
            ->findOneByIdentifier($identifier);

        if ($oauthAuthCodeEntity !== null) {
            $oauthAuthCodeEntity->delete();
        }
    }

    public function createOauthAuthorizationCode(OauthAuthorizationCodeTransfer $oauthAuthorizationCodeTransfer): OauthAuthorizationCodeTransfer
    {
        $this->getFactory()
            ->createAuthCodeMapper()
            ->mapOauthAuthorizationCodeTransferToAuthCodeEntity($oauthAuthorizationCodeTransfer, new SpyOauthCodeFlowAuthCode())
            ->save();

        return $oauthAuthorizationCodeTransfer;
    }

    public function deleteOauthAuthorizationCodeByIdentifier(string $identifier): bool
    {
        return $this->getFactory()
            ->createAuthCodeQuery()
            ->filterByIdentifier($identifier)
            ->delete() > 0;
    }
}

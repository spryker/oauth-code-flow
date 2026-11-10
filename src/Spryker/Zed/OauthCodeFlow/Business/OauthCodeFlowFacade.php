<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\OauthCodeFlow\Business;

use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionDeleteCriteriaTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionRequestTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionResponseTransfer;
use Spryker\Zed\Kernel\Business\AbstractFacade;

/**
 * @method \Spryker\Zed\OauthCodeFlow\Business\OauthCodeFlowBusinessFactory getFactory()
 * @method \Spryker\Zed\OauthCodeFlow\Persistence\OauthCodeFlowRepositoryInterface getRepository()
 * @method \Spryker\Zed\OauthCodeFlow\Persistence\OauthCodeFlowEntityManagerInterface getEntityManager()
 */
class OauthCodeFlowFacade extends AbstractFacade implements OauthCodeFlowFacadeInterface
{
    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function createOauthAuthorizationCodeCollection(
        OauthAuthorizationCodeCollectionRequestTransfer $oauthAuthorizationCodeCollectionRequestTransfer
    ): OauthAuthorizationCodeCollectionResponseTransfer {
        return $this->getFactory()
            ->createAuthorizationCodeIssuer()
            ->createOauthAuthorizationCodeCollection($oauthAuthorizationCodeCollectionRequestTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function deleteOauthAuthorizationCodeCollection(
        OauthAuthorizationCodeCollectionDeleteCriteriaTransfer $oauthAuthorizationCodeCollectionDeleteCriteriaTransfer
    ): OauthAuthorizationCodeCollectionResponseTransfer {
        return $this->getFactory()
            ->createAuthorizationCodeConsumer()
            ->deleteOauthAuthorizationCodeCollection($oauthAuthorizationCodeCollectionDeleteCriteriaTransfer);
    }
}

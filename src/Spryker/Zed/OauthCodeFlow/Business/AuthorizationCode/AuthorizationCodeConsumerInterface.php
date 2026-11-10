<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\OauthCodeFlow\Business\AuthorizationCode;

use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionDeleteCriteriaTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionResponseTransfer;

interface AuthorizationCodeConsumerInterface
{
    public function deleteOauthAuthorizationCodeCollection(
        OauthAuthorizationCodeCollectionDeleteCriteriaTransfer $oauthAuthorizationCodeCollectionDeleteCriteriaTransfer
    ): OauthAuthorizationCodeCollectionResponseTransfer;
}

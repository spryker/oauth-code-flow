<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\OauthCodeFlow\Persistence;

use Generated\Shared\Transfer\OauthAuthorizationCodeTransfer;

interface OauthCodeFlowEntityManagerInterface
{
    public function deleteAuthCodeByIdentifier(string $identifier): void;

    public function createOauthAuthorizationCode(OauthAuthorizationCodeTransfer $oauthAuthorizationCodeTransfer): OauthAuthorizationCodeTransfer;

    public function deleteOauthAuthorizationCodeByIdentifier(string $identifier): bool;
}

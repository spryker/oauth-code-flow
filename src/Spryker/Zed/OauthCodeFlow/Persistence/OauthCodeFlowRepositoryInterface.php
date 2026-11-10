<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\OauthCodeFlow\Persistence;

use Generated\Shared\Transfer\AuthCodeTransfer;

/**
 * @method \Spryker\Zed\OauthCodeFlow\Persistence\OauthCodeFlowPersistenceFactory getFactory()
 */
interface OauthCodeFlowRepositoryInterface
{
    public function findAuthCodeByIdentifier(string $codeId): ?AuthCodeTransfer;

    /**
     * @param list<string> $identifiers
     *
     * @return list<\Generated\Shared\Transfer\OauthAuthorizationCodeTransfer>
     */
    public function getOauthAuthorizationCodesByIdentifiers(array $identifiers): array;

    /**
     * @param list<string> $clientIdentifiers
     *
     * @return list<string>
     */
    public function getOauthClientIdentifiers(array $clientIdentifiers): array;
}

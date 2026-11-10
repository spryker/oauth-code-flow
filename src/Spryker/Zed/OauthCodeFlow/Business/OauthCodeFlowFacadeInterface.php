<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\OauthCodeFlow\Business;

use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionDeleteCriteriaTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionRequestTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeCollectionResponseTransfer;

interface OauthCodeFlowFacadeInterface
{
    /**
     * Specification:
     * - Issues OAuth authorization codes for an authorization request that the caller has already validated and the resource owner has approved.
     * - Requires `OauthAuthorizationCodeTransfer.clientId`, `userIdentifier` and `requestApplication`; adds an error per missing field with `ErrorTransfer.entityIdentifier` set to the item index.
     * - Adds an error when `OauthAuthorizationCodeTransfer.clientId` matches no OAuth client, with `ErrorTransfer.entityIdentifier` set to the item index.
     * - Persists a `spy_oauth_code_flow_auth_code` row per valid item, with a random identifier and an expiry of {@link \Spryker\Zed\OauthCodeFlow\OauthCodeFlowConfig::getAuthCodeTTL()}.
     * - Sets `OauthAuthorizationCodeTransfer.code` to the encrypted payload the authorization code grant redeems: `client_id`, `redirect_uri`, `auth_code_id`, `scopes`, `user_id`, `expire_time`, `code_challenge`, `code_challenge_method` and `applicationContext`.
     * - Adds `OauthAuthorizationCodeTransfer.payloadExtension` entries to the payload; they never replace the keys above.
     * - Encrypts with {@link \Spryker\Zed\OauthCodeFlow\OauthCodeFlowConfig::getEncryptionKey()}, the key the authorization code grant decrypts with.
     * - Persists nothing when `OauthAuthorizationCodeCollectionRequestTransfer.isTransactional` is `true` and any item fails validation.
     *
     * @api
     */
    public function createOauthAuthorizationCodeCollection(
        OauthAuthorizationCodeCollectionRequestTransfer $oauthAuthorizationCodeCollectionRequestTransfer
    ): OauthAuthorizationCodeCollectionResponseTransfer;

    /**
     * Specification:
     * - Consumes authorization codes by `OauthAuthorizationCodeCollectionDeleteCriteriaTransfer.oauthAuthorizationCodeConditions.identifiers` (the `auth_code_id` of the payload).
     * - Returns only the codes this call deleted, so of two concurrent calls for the same identifier exactly one gets the code back.
     * - Returns nothing for identifiers that do not exist or were already consumed.
     * - Deletes an expired code but does not return it.
     * - Does not set `OauthAuthorizationCodeTransfer.code` on returned codes.
     *
     * @api
     */
    public function deleteOauthAuthorizationCodeCollection(
        OauthAuthorizationCodeCollectionDeleteCriteriaTransfer $oauthAuthorizationCodeCollectionDeleteCriteriaTransfer
    ): OauthAuthorizationCodeCollectionResponseTransfer;
}

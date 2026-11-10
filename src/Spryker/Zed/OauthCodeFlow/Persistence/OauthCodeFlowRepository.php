<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\OauthCodeFlow\Persistence;

use Generated\Shared\Transfer\AuthCodeTransfer;
use Generated\Shared\Transfer\OauthAuthorizationCodeTransfer;
use Orm\Zed\Oauth\Persistence\Map\SpyOauthClientTableMap;
use Spryker\Zed\Kernel\Persistence\AbstractRepository;

/**
 * @method \Spryker\Zed\OauthCodeFlow\Persistence\OauthCodeFlowPersistenceFactory getFactory()
 */
class OauthCodeFlowRepository extends AbstractRepository implements OauthCodeFlowRepositoryInterface
{
    public function findAuthCodeByIdentifier(string $codeId): ?AuthCodeTransfer
    {
        $authCodeEntity = $this->getFactory()
            ->createAuthCodeQuery()
            ->filterByIdentifier($codeId)
            ->findOne();

        if ($authCodeEntity === null) {
            return null;
        }

        return $this->getFactory()->createAuthCodeMapper()->mapAuthCodeEntityToAuthCodeTransfer($authCodeEntity, new AuthCodeTransfer());
    }

    /**
     * @param list<string> $identifiers
     *
     * @return list<\Generated\Shared\Transfer\OauthAuthorizationCodeTransfer>
     */
    public function getOauthAuthorizationCodesByIdentifiers(array $identifiers): array
    {
        $authCodeMapper = $this->getFactory()->createAuthCodeMapper();
        $oauthAuthorizationCodeTransfers = [];

        $authCodeEntities = $this->getFactory()
            ->createAuthCodeQuery()
            ->filterByIdentifier_In($identifiers)
            ->find();

        foreach ($authCodeEntities as $authCodeEntity) {
            $oauthAuthorizationCodeTransfers[] = $authCodeMapper->mapAuthCodeEntityToOauthAuthorizationCodeTransfer($authCodeEntity, new OauthAuthorizationCodeTransfer());
        }

        return $oauthAuthorizationCodeTransfers;
    }

    /**
     * @module Oauth
     *
     * @param list<string> $clientIdentifiers
     *
     * @return list<string>
     */
    public function getOauthClientIdentifiers(array $clientIdentifiers): array
    {
        /** @var list<string> $oauthClientIdentifiers */
        $oauthClientIdentifiers = $this->getFactory()
            ->createOauthClientQuery()
            ->filterByIdentifier_In($clientIdentifiers)
            ->select([SpyOauthClientTableMap::COL_IDENTIFIER])
            ->find()
            ->getData();

        return $oauthClientIdentifiers;
    }
}

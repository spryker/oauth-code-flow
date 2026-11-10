<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\OauthCodeFlow\Business;

use Spryker\Zed\Kernel\Business\AbstractBusinessFactory;
use Spryker\Zed\OauthCodeFlow\Business\AuthorizationCode\AuthorizationCodeConsumer;
use Spryker\Zed\OauthCodeFlow\Business\AuthorizationCode\AuthorizationCodeConsumerInterface;
use Spryker\Zed\OauthCodeFlow\Business\AuthorizationCode\AuthorizationCodeIssuer;
use Spryker\Zed\OauthCodeFlow\Business\AuthorizationCode\AuthorizationCodeIssuerInterface;

/**
 * @method \Spryker\Zed\OauthCodeFlow\OauthCodeFlowConfig getConfig()
 * @method \Spryker\Zed\OauthCodeFlow\Persistence\OauthCodeFlowRepositoryInterface getRepository()
 * @method \Spryker\Zed\OauthCodeFlow\Persistence\OauthCodeFlowEntityManagerInterface getEntityManager()
 */
class OauthCodeFlowBusinessFactory extends AbstractBusinessFactory
{
    public function createAuthorizationCodeIssuer(): AuthorizationCodeIssuerInterface
    {
        return new AuthorizationCodeIssuer(
            $this->getEntityManager(),
            $this->getConfig(),
            $this->getRepository(),
        );
    }

    public function createAuthorizationCodeConsumer(): AuthorizationCodeConsumerInterface
    {
        return new AuthorizationCodeConsumer(
            $this->getRepository(),
            $this->getEntityManager(),
        );
    }
}

<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\OauthCodeFlow;

use Spryker\Shared\Kernel\AbstractSharedConfig;

class OauthCodeFlowConfig extends AbstractSharedConfig
{
    /**
     * Specification:
     * - Keys of the decrypted authorization code payload.
     * - The authorization code grant type reads them back, so extensions must never overwrite them.
     *
     * @api
     */
    public const string PAYLOAD_KEY_CLIENT_ID = 'client_id';

    /**
     * @api
     */
    public const string PAYLOAD_KEY_REDIRECT_URI = 'redirect_uri';

    /**
     * @api
     */
    public const string PAYLOAD_KEY_AUTH_CODE_ID = 'auth_code_id';

    /**
     * @api
     */
    public const string PAYLOAD_KEY_SCOPES = 'scopes';

    /**
     * @api
     */
    public const string PAYLOAD_KEY_USER_ID = 'user_id';

    /**
     * @api
     */
    public const string PAYLOAD_KEY_EXPIRE_TIME = 'expire_time';

    /**
     * @api
     */
    public const string PAYLOAD_KEY_CODE_CHALLENGE = 'code_challenge';

    /**
     * @api
     */
    public const string PAYLOAD_KEY_CODE_CHALLENGE_METHOD = 'code_challenge_method';

    /**
     * @api
     */
    public const string PAYLOAD_KEY_APPLICATION_CONTEXT = 'applicationContext';
}

<?php

namespace Palasthotel\ProLitteris;

/**
 * Test double for the plugin class. The real one lives in the plugin's main file, which
 * has side effects on load and can't be included. The constants are copied from there;
 * PluginStubTest fails when they drift apart.
 */
class Plugin {

	// components, assigned by the tests
	public $pixel;
	public $repository;
	public $post;
	public $database;
	public $media;
	public $user;
	public $api;
	public $assets;

	public string $path = '';
	public string $url = '';
	public string $basename = 'palasthotel-integration-for-prolitteris/palasthotel-integration-for-prolitteris.php';

	const DOMAIN = "palasthotel-integration-for-prolitteris";
	const DASHBOARD_WIDGET_ID = "pro_litteris_dashboard";
	const HANDLE_GUTENBERG_JS = "pro_litteris_gutenberg_script";
	const HANDLE_GUTENBERG_CSS = "pro_litteris_gutenberg_style";
	const SCHEDULE_REFILL_PIXEL_POOL = "pro_litteris_schedule_refill_pixel_pool";
	const ACTION_BEFORE_MESSAGE_CONTENT = "pro_litteris_before_message_content";
	const ACTION_AFTER_MESSAGE_CONTENT = "pro_litteris_after_message_content";
	const FILTER_PREVENT_PIXEL_ASSIGN = "pro_litteris_prevent_pixel_assign";
	const FILTER_POST_MESSAGE_CONTENT = "pro_litteris_post_message_content";
	const FILTER_POST_AUTHORS = "pro_litteris_post_authors";
	const FILTER_POST_TYPES = "pro_litteris_post_types";
	const FILTER_RENDER_PIXEL = "pro_litteris_render_pixel";
	const FILTER_POST_HAS_PAYWALL = "pro_litteris_post_has_paywall";
	const OPTION_PIXEL_POOL_SIZE = "_pro_litteris_pixel_pool_size";
	const OPTION_MIN_CHAR_COUNT = "_pro_litteris_min_char_count";
	const USER_META_PRO_LITTERIS_ID = "_pro_litteris_id";
	const USER_META_PRO_LITTERIS_NAME = "_pro_litteris_name";
	const USER_META_PRO_LITTERIS_SURNAME = "_pro_litteris_surname";
	const ERROR_CODE_CONFIG = 'pro-litteris-config-error';
	const ERROR_CODE_REQUEST = 'pro-litteris-request-error';
	const ERROR_CODE_RESPONSE = 'pro-litteris-response-error';
	const ERROR_CODE_ASSIGN_PIXEL = 'pro-litteris-assigned-pixel';
	const ERROR_CODE_PUSH_MESSAGE = 'pro-litteris-push-message';
	const POST_META_PUSH_MESSAGE_ERROR = "_pro-litteris-push-message-error";
	const POST_META_PUSH_MESSAGE_ERROR_DATA = "_pro-litteris-push-message-error-data";
	const ATTACHMENT_META_AUTHOR = "pro_litteris_attachment_author";
	const REST_FIELD = "pro_litteris";
	const REST_FIELD_ATTACHMENT_AUTHOR = "pro_litteris_author";
}

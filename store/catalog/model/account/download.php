<?php
namespace Opencart\Catalog\Model\Account;
/**
 * Class Download
 *
 * Can be called using $this->load->model('account/download');
 *
 * @package Opencart\Catalog\Model\Account
 */
class Download extends \Opencart\System\Engine\Model {
	/**
	 * Get Download
	 *
	 * Get the record of the download record in the database.
	 *
	 * @param int $download_id primary key of the download record
	 *
	 * @return array<string, mixed> download record that has download ID
	 *
	 * @example
	 *
	 * $this->load->model('account/download');
	 *
	 * $download_info = $this->model_account_download->getDownload($download_id);
	 */
	public function getDownload(int $download_id): array {
		$implode = [];

		$order_statuses = (array)$this->config->get('config_complete_status');

		foreach ($order_statuses as $order_status_id) {
			$implode[] = "`o`.`order_status_id` = '" . (int)$order_status_id . "'";
		}

		if ($implode) {
			$query = $this->db->query("SELECT `d`.`filename`, `d`.`mask` FROM `" . DB_PREFIX . "order` `o` LEFT JOIN `" . DB_PREFIX . "order_product` `op` ON (`o`.`order_id` = `op`.`order_id`) LEFT JOIN `" . DB_PREFIX . "product_to_download` `p2d` ON (`op`.`product_id` = `p2d`.`product_id`) LEFT JOIN `" . DB_PREFIX . "download` `d` ON (`p2d`.`download_id` = `d`.`download_id`) WHERE `o`.`customer_id` = '" . (int)$this->customer->getId() . "' AND (" . implode(" OR ", $implode) . ") AND `d`.`download_id` = '" . (int)$download_id . "'");

			return $query->row;
		}

		return [];
	}

	/**
	 * Get Order Downloads
	 *
	 * Get every download attached to a paid order, without requiring a customer account.
	 * Used for guest / PayPal Express orders and for the order-success page.
	 *
	 * @param int $order_id primary key of the order
	 *
	 * @return array<int, array<string, mixed>> download records
	 */
	public function getOrderDownloads(int $order_id): array {
		$implode = [];

		$order_statuses = (array)$this->config->get('config_complete_status');

		foreach ($order_statuses as $order_status_id) {
			$implode[] = "`o`.`order_status_id` = '" . (int)$order_status_id . "'";
		}

		if ($implode) {
			$query = $this->db->query("SELECT DISTINCT `d`.`download_id`, `d`.`filename`, `d`.`mask`, `dd`.`name` FROM `" . DB_PREFIX . "order` `o` LEFT JOIN `" . DB_PREFIX . "order_product` `op` ON (`o`.`order_id` = `op`.`order_id`) LEFT JOIN `" . DB_PREFIX . "product_to_download` `p2d` ON (`op`.`product_id` = `p2d`.`product_id`) LEFT JOIN `" . DB_PREFIX . "download` `d` ON (`p2d`.`download_id` = `d`.`download_id`) LEFT JOIN `" . DB_PREFIX . "download_description` `dd` ON (`d`.`download_id` = `dd`.`download_id`) WHERE `o`.`order_id` = '" . (int)$order_id . "' AND `o`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND (" . implode(" OR ", $implode) . ") AND `dd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' AND `d`.`download_id` > '0' ORDER BY `d`.`download_id` ASC");

			return $query->rows;
		}

		return [];
	}

	/**
	 * Get Order Download
	 *
	 * Get a single download attached to a paid order, without requiring a customer account.
	 *
	 * @param int $order_id    primary key of the order
	 * @param int $download_id primary key of the download
	 *
	 * @return array<string, mixed> download record
	 */
	public function getOrderDownload(int $order_id, int $download_id): array {
		$implode = [];

		$order_statuses = (array)$this->config->get('config_complete_status');

		foreach ($order_statuses as $order_status_id) {
			$implode[] = "`o`.`order_status_id` = '" . (int)$order_status_id . "'";
		}

		if ($implode) {
			$query = $this->db->query("SELECT `d`.`download_id`, `d`.`filename`, `d`.`mask` FROM `" . DB_PREFIX . "order` `o` LEFT JOIN `" . DB_PREFIX . "order_product` `op` ON (`o`.`order_id` = `op`.`order_id`) LEFT JOIN `" . DB_PREFIX . "product_to_download` `p2d` ON (`op`.`product_id` = `p2d`.`product_id`) LEFT JOIN `" . DB_PREFIX . "download` `d` ON (`p2d`.`download_id` = `d`.`download_id`) WHERE `o`.`order_id` = '" . (int)$order_id . "' AND `o`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND (" . implode(" OR ", $implode) . ") AND `d`.`download_id` = '" . (int)$download_id . "'");

			return $query->row;
		}

		return [];
	}

	/**
	 * Get Guest Token
	 *
	 * Build a signed token that authorises a download link for one order and one file.
	 * The signing key lives in config.php (not in Git), so tokens cannot be forged.
	 *
	 * @param int $order_id    primary key of the order
	 * @param int $download_id primary key of the download
	 *
	 * @return string
	 */
	public function getGuestToken(int $order_id, int $download_id): string {
		return hash_hmac('sha256', $order_id . '|' . $download_id, $this->getGuestKey());
	}

	/**
	 * Get Paid Order IDs By Customer
	 *
	 * Returns the paid orders that belong to a customer account. Used to list
	 * the buyer's downloads on the cart page and on the download page.
	 *
	 * @param int $customer_id primary key of the customer
	 *
	 * @return array<int>
	 */
	public function getPaidOrderIdsByCustomer(int $customer_id): array {
		if (!$customer_id) {
			return [];
		}

		$implode = [];

		foreach ((array)$this->config->get('config_complete_status') as $order_status_id) {
			$implode[] = "`order_status_id` = '" . (int)$order_status_id . "'";
		}

		if (!$implode) {
			return [];
		}

		$query = $this->db->query("SELECT `order_id` FROM `" . DB_PREFIX . "order` WHERE `customer_id` = '" . (int)$customer_id . "' AND `store_id` = '" . (int)$this->config->get('config_store_id') . "' AND (" . implode(" OR ", $implode) . ") ORDER BY `order_id` DESC");

		return array_column($query->rows, 'order_id');
	}

	/**
	 * Get Cookie Order IDs
	 *
	 * Guest buyers have no account, so their paid orders are remembered in a
	 * signed cookie. Returns only order IDs whose signature verifies.
	 *
	 * @return array<int>
	 */
	public function getCookieOrderIds(): array {
		$cookie = isset($this->request->cookie['download_orders']) ? (string)$this->request->cookie['download_orders'] : '';

		if (!$cookie || strpos($cookie, '.') === false) {
			return [];
		}

		[$payload, $signature] = explode('.', $cookie, 2);

		if (!hash_equals(hash_hmac('sha256', $payload, $this->getGuestKey()), $signature)) {
			return [];
		}

		$order_ids = [];

		foreach (explode('-', $payload) as $order_id) {
			$order_id = (int)$order_id;

			if ($order_id > 0) {
				$order_ids[$order_id] = $order_id;
			}
		}

		return array_values($order_ids);
	}

	/**
	 * Set Order Cookie
	 *
	 * Adds a paid order to the signed guest cookie so the buyer can download
	 * the files later, even without an account. The cookie is signed with the
	 * key from config.php and cannot be forged.
	 *
	 * @param int $order_id primary key of the order
	 *
	 * @return void
	 */
	public function setOrderCookie(int $order_id): void {
		if (!$order_id || headers_sent()) {
			return;
		}

		$order_ids = $this->getCookieOrderIds();

		$order_ids[] = $order_id;
		$order_ids = array_unique($order_ids);

		sort($order_ids);

		$payload = implode('-', $order_ids);

		$value = $payload . '.' . hash_hmac('sha256', $payload, $this->getGuestKey());

		setcookie('download_orders', $value, [
			'expires'  => time() + (86400 * 365),
			'path'     => '/',
			'secure'   => !empty($this->request->server['HTTPS']),
			'httponly' => true,
			'samesite' => 'Lax'
		]);

		// Make the new value visible to the rest of this request.
		$_COOKIE['download_orders'] = $value;
		$this->request->cookie['download_orders'] = $value;
	}

	/**
	 * Get Guest Key
	 *
	 * @return string signing key that never leaves the server
	 */
	private function getGuestKey(): string {
		return DB_PASSWORD . '|' . DB_DATABASE;
	}

	/**
	 * Get Downloads
	 *
	 * Get the record of the download records in the database.
	 *
	 * @param int $start
	 * @param int $limit
	 *
	 * @return array<int, array<string, mixed>> download records
	 *
	 * @example
	 *
	 * $this->load->model('account/download');
	 *
	 * $results = $this->model_account_download->getDownloads();
	 */
	public function getDownloads(int $start = 0, int $limit = 20): array {
		if ($start < 0) {
			$start = 0;
		}

		if ($limit < 1) {
			$limit = 20;
		}

		$implode = [];

		$order_statuses = (array)$this->config->get('config_complete_status');

		foreach ($order_statuses as $order_status_id) {
			$implode[] = "`o`.`order_status_id` = '" . (int)$order_status_id . "'";
		}

		if ($implode) {
			$query = $this->db->query("SELECT DISTINCT `d`.`download_id`, `o`.`order_id`, `o`.`date_added`, `dd`.`name`, `d`.`filename` FROM `" . DB_PREFIX . "order` `o` LEFT JOIN `" . DB_PREFIX . "order_product` `op` ON (`o`.`order_id` = `op`.`order_id`) LEFT JOIN `" . DB_PREFIX . "product_to_download` `p2d` ON (`op`.`product_id` = `p2d`.`product_id`) LEFT JOIN `" . DB_PREFIX . "download` `d` ON (`p2d`.`download_id` = `d`.`download_id`) LEFT JOIN `" . DB_PREFIX . "download_description` `dd` ON (`d`.`download_id` = `dd`.`download_id`) WHERE `o`.`customer_id` = '" . (int)$this->customer->getId() . "' AND `o`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND (" . implode(" OR ", $implode) . ") AND `dd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "' ORDER BY `d`.`date_added` DESC LIMIT " . (int)$start . "," . (int)$limit);

			return $query->rows;
		}

		return [];
	}

	/**
	 * Get Total Downloads
	 *
	 * Get the total number of total download records in the database.
	 *
	 * @return int total number of download records
	 *
	 * @example
	 *
	 * $this->load->model('account/download');
	 *
	 * $download_total = $this->model_account_download->getTotalDownloads();
	 */
	public function getTotalDownloads(): int {
		$implode = [];

		$order_statuses = (array)$this->config->get('config_complete_status');

		foreach ($order_statuses as $order_status_id) {
			$implode[] = "`o`.`order_status_id` = '" . (int)$order_status_id . "'";
		}

		if ($implode) {
			$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "order` `o` LEFT JOIN `" . DB_PREFIX . "order_product` `op` ON (`o`.`order_id` = `op`.`order_id`) LEFT JOIN `" . DB_PREFIX . "product_to_download` `p2d` ON (`op`.`product_id` = `p2d`.`product_id`) WHERE `o`.`customer_id` = '" . (int)$this->customer->getId() . "' AND `o`.`store_id` = '" . (int)$this->config->get('config_store_id') . "' AND (" . implode(" OR ", $implode) . ") AND `p2d`.`download_id` > '0'");

			return $query->row['total'];
		}

		return 0;
	}

	/**
	 * Add Report
	 *
	 * Create a new download report record in the database.
	 *
	 * @param int    $download_id primary key of the download record
	 * @param string $ip
	 * @param string $country
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('account/download');
	 *
	 * $this->model_account_download->addReport($download_id, $ip, $country);
	 */
	public function addReport(int $download_id, string $ip, string $country = ''): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "download_report` SET `download_id` = '" . (int)$download_id . "', `store_id` = '" . (int)$this->config->get('config_store_id') . "', `ip` = '" . $this->db->escape($ip) . "', `country` = '" . $this->db->escape($country) . "', `date_added` = NOW()");
	}
}

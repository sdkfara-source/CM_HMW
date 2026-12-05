<?php
namespace Opencart\Catalog\Controller\Checkout;
/**
 * Class Download
 *
 * Guest downloads for paid orders. A buyer who checked out with PayPal Express
 * (or as a guest) has no customer account, so the normal account/download page
 * cannot serve them. Access is authorised by a signed token in the URL.
 *
 * @package Opencart\Catalog\Controller\Checkout
 */
class Download extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * Shows a form that lets a buyer retrieve the downloads of an order using
	 * the order number and the e-mail used at checkout.
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('checkout/download');

		$this->load->model('checkout/order');
		$this->load->model('account/download');

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('checkout/download', 'language=' . $this->config->get('config_language'))
		];

		$data['action'] = $this->url->link('checkout/download', 'language=' . $this->config->get('config_language'));

		$data['order_id'] = isset($this->request->post['order_id']) ? (int)$this->request->post['order_id'] : (isset($this->request->get['order_id']) ? (int)$this->request->get['order_id'] : 0);
		$data['email'] = isset($this->request->post['email']) ? (string)$this->request->post['email'] : '';

		$data['error_warning'] = '';

		if ($this->request->server['REQUEST_METHOD'] == 'POST') {
			$order_info = $data['order_id'] ? $this->model_checkout_order->getOrder($data['order_id']) : [];

			if (!$order_info || !$data['email'] || strcasecmp($order_info['email'], $data['email']) !== 0) {
				$data['error_warning'] = $this->language->get('error_order');
			} else {
				$results = $this->model_account_download->getOrderDownloads($data['order_id']);

				if (!$results) {
					$data['error_warning'] = $this->language->get('error_not_paid');
				} else {
					// Remember the order in the signed guest cookie so it is
					// listed automatically on the next visit.
					$this->model_account_download->setOrderCookie($data['order_id']);
				}
			}
		}

		// Every paid order that belongs to this visitor (cookie) or account.
		$data['orders'] = $this->getDownloadOrders();

		$this->document->setTitle($this->language->get('heading_title'));

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('checkout/download', $data));
	}

	/**
	 * Get Download Orders
	 *
	 * Groups every available download by the paid order it belongs to. Guest
	 * orders come from the signed cookie; account orders come from the
	 * customer's paid order list.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function getDownloadOrders(): array {
		$order_ids = $this->model_account_download->getCookieOrderIds();

		if ($this->customer->isLogged()) {
			$order_ids = array_merge($order_ids, $this->model_account_download->getPaidOrderIdsByCustomer((int)$this->customer->getId()));
		}

		$order_ids = array_values(array_unique(array_map('intval', $order_ids)));

		rsort($order_ids);

		$orders = [];

		foreach ($order_ids as $order_id) {
			$results = $this->model_account_download->getOrderDownloads($order_id);

			if (!$results) {
				continue;
			}

			$downloads = [];

			foreach ($results as $result) {
				$downloads[] = [
					'name' => $result['name'] ?: basename($result['filename']),
					'href' => $this->url->link('checkout/download.file', 'language=' . $this->config->get('config_language') . '&order_id=' . $order_id . '&download_id=' . $result['download_id'] . '&token=' . $this->model_account_download->getGuestToken($order_id, (int)$result['download_id']))
				];
			}

			$orders[] = [
				'order_id'  => $order_id,
				'downloads' => $downloads
			];
		}

		return $orders;
	}

	/**
	 * File
	 *
	 * Streams a single download file when the signed token is valid and the
	 * order is in a completed (paid) status.
	 *
	 * @return void
	 */
	public function file(): void {
		$this->load->language('checkout/download');

		$order_id = isset($this->request->get['order_id']) ? (int)$this->request->get['order_id'] : 0;
		$download_id = isset($this->request->get['download_id']) ? (int)$this->request->get['download_id'] : 0;
		$token = isset($this->request->get['token']) ? (string)$this->request->get['token'] : '';

		$this->load->model('account/download');

		if (!$order_id || !$download_id || !$token || !hash_equals($this->model_account_download->getGuestToken($order_id, $download_id), $token)) {
			$this->response->addHeader($this->request->server['SERVER_PROTOCOL'] . ' 403 Forbidden');
			$this->response->setOutput($this->language->get('error_token'));
			return;
		}

		$download_info = $this->model_account_download->getOrderDownload($order_id, $download_id);

		if (!$download_info) {
			$this->response->addHeader($this->request->server['SERVER_PROTOCOL'] . ' 403 Forbidden');
			$this->response->setOutput($this->language->get('error_not_paid'));
			return;
		}

		$file = DIR_DOWNLOAD . $download_info['filename'];
		$mask = basename($download_info['mask']);

		if (!is_file($file)) {
			$this->response->addHeader($this->request->server['SERVER_PROTOCOL'] . ' 404 Not Found');
			$this->response->setOutput(sprintf($this->language->get('error_not_found'), basename($file)));
			return;
		}

		header('Content-Type: application/octet-stream');
		$download_name = $mask ?: basename($file);
		header('Content-Disposition: attachment; filename="' . basename($download_info['filename']) . '"; filename*=UTF-8\'\'' . rawurlencode($download_name));
		header('Expires: 0');
		header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
		header('Pragma: public');
		header('Content-Length: ' . filesize($file));

		if (ob_get_level()) {
			ob_end_clean();
		}

		readfile($file);

		$this->model_account_download->addReport($download_id, oc_get_ip());

		exit();
	}
}

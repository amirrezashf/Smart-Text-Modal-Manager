<?php
/**
 * Plugin Name: Smart Text Modal Manager
 * Description: Create, manage, schedule, and display smart text modals in WordPress with audience targeting, device targeting, session limits, auto-close, and basic interaction statistics.
 * Version: 1.0.0
 * Author: Amirreza Shayesteh Far
 * Text Domain: smart-text-modal-manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
|--------------------------------------------------------------------------
| Smart Text Modal Manager
|--------------------------------------------------------------------------
| فقط برای administrator
| امکان ذخیره چند مودال و فعال بودن فقط یک مودال
|--------------------------------------------------------------------------
*/

/* =========================
 * ابزارها
 * ========================= */

function fa_tm_is_super_admin_only() {
	return current_user_can( 'administrator' );
}

function fa_tm_post_type() {
	return 'fa_text_modal';
}

function fa_tm_active_option_key() {
	return 'fa_tm_active_modal_id';
}

function fa_tm_nonce_action() {
	return 'fa_tm_admin_action';
}

function fa_tm_nonce_name() {
	return 'fa_tm_nonce';
}

function fa_tm_sanitize_hex_color( $color, $fallback = '#000000' ) {
	$color = trim( (string) $color );

	if ( preg_match( '/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $color ) ) {
		return $color;
	}

	return $fallback;
}

function fa_tm_get_modal_meta( $post_id ) {
	$defaults = array(
		'content'               => '',
		'delay_value'           => 3,
		'delay_unit'            => 'seconds',
		'btn1_text'             => '',
		'btn1_url'              => '',
		'btn1_new_tab'          => 0,
		'btn2_text'             => '',
		'btn2_url'              => '',
		'btn2_new_tab'          => 0,
		'audience'              => 'all',
		'schedule_enabled'      => 0,
		'start_datetime'        => '',
		'end_datetime'          => '',
		'daily_hour_enabled'    => 0,
		'daily_hour_start'      => '',
		'daily_hour_end'        => '',
		'device_target'         => 'all',
		'session_show_limit'    => 1,
		'font_size'             => 15,
		'font_color'            => '#000000',
		'auto_close_enabled'    => 0,
		'auto_close_value'      => 0,
		'auto_close_unit'       => 'seconds',
		'impressions'           => 0,
		'close_count'           => 0,
		'btn1_clicks'           => 0,
		'btn2_clicks'           => 0,
	);

	$data = array();

	foreach ( $defaults as $key => $default ) {
		$val          = get_post_meta( $post_id, '_fa_tm_' . $key, true );
		$data[ $key ] = ( $val === '' ) ? $default : $val;
	}

	$data['delay_value']        = max( 0, absint( $data['delay_value'] ) );
	$data['btn1_new_tab']       = ! empty( $data['btn1_new_tab'] ) ? 1 : 0;
	$data['btn2_new_tab']       = ! empty( $data['btn2_new_tab'] ) ? 1 : 0;
	$data['schedule_enabled']   = ! empty( $data['schedule_enabled'] ) ? 1 : 0;
	$data['daily_hour_enabled'] = ! empty( $data['daily_hour_enabled'] ) ? 1 : 0;
	$data['font_size']          = max( 10, min( 40, absint( $data['font_size'] ) ) );
	$data['font_color']         = fa_tm_sanitize_hex_color( $data['font_color'], '#000000' );
	$data['session_show_limit'] = max( 1, min( 5, absint( $data['session_show_limit'] ) ) );
	$data['auto_close_enabled'] = ! empty( $data['auto_close_enabled'] ) ? 1 : 0;
	$data['auto_close_value']   = max( 0, absint( $data['auto_close_value'] ) );
	$data['auto_close_unit']    = in_array( $data['auto_close_unit'], array( 'seconds', 'minutes' ), true ) ? $data['auto_close_unit'] : 'seconds';
	$data['impressions']        = absint( $data['impressions'] );
	$data['close_count']        = absint( $data['close_count'] );
	$data['btn1_clicks']        = absint( $data['btn1_clicks'] );
	$data['btn2_clicks']        = absint( $data['btn2_clicks'] );

	return $data;
}

function fa_tm_update_modal_meta( $post_id, $raw ) {
	$delay_unit = (
		isset( $raw['delay_unit'] ) &&
		in_array( $raw['delay_unit'], array( 'seconds', 'minutes' ), true )
	) ? $raw['delay_unit'] : 'seconds';

	$auto_close_unit = (
		isset( $raw['auto_close_unit'] ) &&
		in_array( $raw['auto_close_unit'], array( 'seconds', 'minutes' ), true )
	) ? $raw['auto_close_unit'] : 'seconds';

	$audience = (
		isset( $raw['audience'] ) &&
		in_array( $raw['audience'], array( 'all', 'logged_in', 'logged_out' ), true )
	) ? $raw['audience'] : 'all';

	$device_target = (
		isset( $raw['device_target'] ) &&
		in_array(
			$raw['device_target'],
			array(
				'all',
				'desktop',
				'tablet',
				'mobile',
				'desktop_tablet',
				'tablet_mobile',
				'desktop_mobile',
			),
			true
		)
	) ? $raw['device_target'] : 'all';

	$session_show_limit = isset( $raw['session_show_limit'] )
		? max( 1, min( 5, absint( $raw['session_show_limit'] ) ) )
		: 1;

	$data = array(
		'content'               => isset( $raw['content'] ) ? wp_kses_post( $raw['content'] ) : '',
		'delay_value'           => isset( $raw['delay_value'] ) ? max( 0, absint( $raw['delay_value'] ) ) : 0,
		'delay_unit'            => $delay_unit,
		'btn1_text'             => isset( $raw['btn1_text'] ) ? sanitize_text_field( $raw['btn1_text'] ) : '',
		'btn1_url'              => isset( $raw['btn1_url'] ) ? esc_url_raw( $raw['btn1_url'] ) : '',
		'btn1_new_tab'          => ! empty( $raw['btn1_new_tab'] ) ? 1 : 0,
		'btn2_text'             => isset( $raw['btn2_text'] ) ? sanitize_text_field( $raw['btn2_text'] ) : '',
		'btn2_url'              => isset( $raw['btn2_url'] ) ? esc_url_raw( $raw['btn2_url'] ) : '',
		'btn2_new_tab'          => ! empty( $raw['btn2_new_tab'] ) ? 1 : 0,
		'audience'              => $audience,
		'schedule_enabled'      => ! empty( $raw['schedule_enabled'] ) ? 1 : 0,
		'start_datetime'        => isset( $raw['start_datetime'] ) ? sanitize_text_field( $raw['start_datetime'] ) : '',
		'end_datetime'          => isset( $raw['end_datetime'] ) ? sanitize_text_field( $raw['end_datetime'] ) : '',
		'daily_hour_enabled'    => ! empty( $raw['daily_hour_enabled'] ) ? 1 : 0,
		'daily_hour_start'      => isset( $raw['daily_hour_start'] ) ? sanitize_text_field( $raw['daily_hour_start'] ) : '',
		'daily_hour_end'        => isset( $raw['daily_hour_end'] ) ? sanitize_text_field( $raw['daily_hour_end'] ) : '',
		'device_target'         => $device_target,
		'session_show_limit'    => $session_show_limit,
		'font_size'             => isset( $raw['font_size'] ) ? max( 10, min( 40, absint( $raw['font_size'] ) ) ) : 15,
		'font_color'            => isset( $raw['font_color'] ) ? fa_tm_sanitize_hex_color( $raw['font_color'], '#000000' ) : '#000000',
		'auto_close_enabled'    => ! empty( $raw['auto_close_enabled'] ) ? 1 : 0,
		'auto_close_value'      => isset( $raw['auto_close_value'] ) ? max( 0, absint( $raw['auto_close_value'] ) ) : 0,
		'auto_close_unit'       => $auto_close_unit,
	);

	foreach ( $data as $key => $value ) {
		update_post_meta( $post_id, '_fa_tm_' . $key, $value );
	}
}

function fa_tm_get_all_modals() {
	return get_posts(
		array(
			'post_type'      => fa_tm_post_type(),
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
}

function fa_tm_get_active_modal_id() {
	return absint( get_option( fa_tm_active_option_key(), 0 ) );
}

function fa_tm_set_active_modal_id( $post_id ) {
	update_option( fa_tm_active_option_key(), absint( $post_id ), false );
}

function fa_tm_clear_active_if_deleted( $post_id ) {
	if ( get_post_type( $post_id ) !== fa_tm_post_type() ) {
		return;
	}

	if ( fa_tm_get_active_modal_id() === absint( $post_id ) ) {
		delete_option( fa_tm_active_option_key() );
	}
}

add_action( 'before_delete_post', 'fa_tm_clear_active_if_deleted' );
add_action( 'trashed_post', 'fa_tm_clear_active_if_deleted' );

/* =========================
 * ثبت پست تایپ مخفی
 * ========================= */

add_action( 'init', 'fa_tm_register_post_type' );

function fa_tm_register_post_type() {
	register_post_type(
		fa_tm_post_type(),
		array(
			'labels' => array(
				'name'          => 'مودال‌های متنی',
				'singular_name' => 'مودال متنی',
			),
			'public'              => false,
			'show_ui'             => false,
			'show_in_menu'        => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
		)
	);
}

/* =========================
 * منوی ادمین
 * ========================= */

add_action( 'admin_menu', 'fa_tm_register_admin_menu' );

function fa_tm_register_admin_menu() {
	if ( ! fa_tm_is_super_admin_only() ) {
		return;
	}

	add_menu_page(
		'مودال متنی',
		'مودال متنی',
		'administrator',
		'fa-text-modal-manager',
		'fa_tm_admin_page',
		'dashicons-format-chat',
		58
	);
}

/* =========================
 * پردازش فرم
 * ========================= */

add_action( 'admin_init', 'fa_tm_handle_admin_actions' );

function fa_tm_handle_admin_actions() {
	if ( ! is_admin() || ! fa_tm_is_super_admin_only() ) {
		return;
	}

	if ( empty( $_POST['fa_tm_action'] ) ) {
		return;
	}

	check_admin_referer( fa_tm_nonce_action(), fa_tm_nonce_name() );

	$action = sanitize_text_field( wp_unslash( $_POST['fa_tm_action'] ) );

	if ( $action === 'save_modal' ) {
		$post_id = isset( $_POST['fa_tm_post_id'] ) ? absint( $_POST['fa_tm_post_id'] ) : 0;
		$title   = isset( $_POST['fa_tm']['title'] ) ? sanitize_text_field( wp_unslash( $_POST['fa_tm']['title'] ) ) : '';

		$postarr = array(
			'post_type'   => fa_tm_post_type(),
			'post_status' => 'publish',
			'post_title'  => $title,
		);

		if ( $post_id > 0 ) {
			$postarr['ID'] = $post_id;
			$new_post_id   = wp_update_post( $postarr, true );
		} else {
			$new_post_id = wp_insert_post( $postarr, true );
		}

		if ( ! is_wp_error( $new_post_id ) && $new_post_id ) {
			$raw = isset( $_POST['fa_tm'] ) && is_array( $_POST['fa_tm'] )
				? wp_unslash( $_POST['fa_tm'] )
				: array();

			fa_tm_update_modal_meta( $new_post_id, $raw );

			if ( ! empty( $_POST['fa_tm_set_active'] ) ) {
				fa_tm_set_active_modal_id( $new_post_id );
			}

			wp_safe_redirect( admin_url( 'admin.php?page=fa-text-modal-manager&message=saved' ) );
			exit;
		}
	}

	if ( $action === 'set_active' ) {
		$post_id = isset( $_POST['fa_tm_post_id'] ) ? absint( $_POST['fa_tm_post_id'] ) : 0;

		if ( $post_id > 0 && get_post_type( $post_id ) === fa_tm_post_type() ) {
			fa_tm_set_active_modal_id( $post_id );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=fa-text-modal-manager&message=activated' ) );
		exit;
	}

	if ( $action === 'deactivate_active' ) {
		delete_option( fa_tm_active_option_key() );

		wp_safe_redirect( admin_url( 'admin.php?page=fa-text-modal-manager&message=deactivated' ) );
		exit;
	}

	if ( $action === 'delete_modal' ) {
		$post_id = isset( $_POST['fa_tm_post_id'] ) ? absint( $_POST['fa_tm_post_id'] ) : 0;

		if ( $post_id > 0 && get_post_type( $post_id ) === fa_tm_post_type() ) {
			wp_delete_post( $post_id, true );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=fa-text-modal-manager&message=deleted' ) );
		exit;
	}
}

/* =========================
 * آمار
 * ========================= */

function fa_tm_increment_stat( $post_id, $meta_key ) {
	$post_id = absint( $post_id );

	if ( $post_id <= 0 || get_post_type( $post_id ) !== fa_tm_post_type() ) {
		return false;
	}

	$allowed = array( 'impressions', 'close_count', 'btn1_clicks', 'btn2_clicks' );

	if ( ! in_array( $meta_key, $allowed, true ) ) {
		return false;
	}

	$current = absint( get_post_meta( $post_id, '_fa_tm_' . $meta_key, true ) );
	$current++;

	update_post_meta( $post_id, '_fa_tm_' . $meta_key, $current );

	return true;
}

function fa_tm_ajax_track_event() {
	$post_id = isset( $_POST['modal_id'] ) ? absint( $_POST['modal_id'] ) : 0;
	$event   = isset( $_POST['event_name'] ) ? sanitize_text_field( wp_unslash( $_POST['event_name'] ) ) : '';

	$map = array(
		'impression' => 'impressions',
		'close'      => 'close_count',
		'btn1'       => 'btn1_clicks',
		'btn2'       => 'btn2_clicks',
	);

	if ( $post_id <= 0 || empty( $map[ $event ] ) ) {
		wp_send_json_error( array( 'message' => 'invalid' ), 400 );
	}

	fa_tm_increment_stat( $post_id, $map[ $event ] );

	wp_send_json_success();
}

add_action( 'wp_ajax_fa_tm_track_event', 'fa_tm_ajax_track_event' );
add_action( 'wp_ajax_nopriv_fa_tm_track_event', 'fa_tm_ajax_track_event' );

/* =========================
 * صفحه ادمین
 * ========================= */

function fa_tm_admin_page() {
	if ( ! fa_tm_is_super_admin_only() ) {
		wp_die( 'عدم دسترسی' );
	}

	$edit_id      = isset( $_GET['edit_modal'] ) ? absint( $_GET['edit_modal'] ) : 0;
	$active_id    = fa_tm_get_active_modal_id();
	$is_edit_mode = ( $edit_id > 0 && get_post_type( $edit_id ) === fa_tm_post_type() );
	$modals       = fa_tm_get_all_modals();

	$current = array(
		'ID'    => 0,
		'title' => '',
	);

	$meta = array(
		'content'               => '',
		'delay_value'           => 3,
		'delay_unit'            => 'seconds',
		'btn1_text'             => '',
		'btn1_url'              => '',
		'btn1_new_tab'          => 0,
		'btn2_text'             => '',
		'btn2_url'              => '',
		'btn2_new_tab'          => 0,
		'audience'              => 'all',
		'schedule_enabled'      => 0,
		'start_datetime'        => '',
		'end_datetime'          => '',
		'daily_hour_enabled'    => 0,
		'daily_hour_start'      => '',
		'daily_hour_end'        => '',
		'device_target'         => 'all',
		'session_show_limit'    => 1,
		'font_size'             => 15,
		'font_color'            => '#000000',
		'auto_close_enabled'    => 0,
		'auto_close_value'      => 0,
		'auto_close_unit'       => 'seconds',
		'impressions'           => 0,
		'close_count'           => 0,
		'btn1_clicks'           => 0,
		'btn2_clicks'           => 0,
	);

	if ( $is_edit_mode ) {
		$post_obj = get_post( $edit_id );

		if ( $post_obj ) {
			$current['ID']    = $post_obj->ID;
			$current['title'] = $post_obj->post_title;
			$meta             = fa_tm_get_modal_meta( $edit_id );
		}
	}

	$message = isset( $_GET['message'] ) ? sanitize_text_field( wp_unslash( $_GET['message'] ) ) : '';
	?>
	<div class="wrap fa-tm-admin-wrap">
		<h1 style="margin-bottom:18px;">مودال متنی</h1>

		<?php if ( $message === 'saved' ) : ?>
			<div class="notice notice-success is-dismissible"><p>مودال با موفقیت ذخیره شد.</p></div>
		<?php elseif ( $message === 'activated' ) : ?>
			<div class="notice notice-success is-dismissible"><p>مودال انتخاب‌شده فعال شد.</p></div>
		<?php elseif ( $message === 'deactivated' ) : ?>
			<div class="notice notice-warning is-dismissible"><p>مودال فعال غیرفعال شد.</p></div>
		<?php elseif ( $message === 'deleted' ) : ?>
			<div class="notice notice-success is-dismissible"><p>مودال حذف شد.</p></div>
		<?php endif; ?>

		<style>
			.fa-tm-admin-wrap{max-width:1280px}
			.fa-tm-layout{display:grid;grid-template-columns:1.2fr .8fr;gap:18px;margin-top:18px}
			.fa-tm-card{background:#fff;border:1px solid #ece7f6;border-radius:16px;padding:18px;box-shadow:0 12px 30px rgba(29,19,51,.05)}
			.fa-tm-card h2{margin:0 0 16px;font-size:18px;line-height:1.7}
			.fa-tm-field{margin-bottom:16px}
			.fa-tm-field label{display:block;font-weight:600;margin-bottom:8px}
			.fa-tm-input,.fa-tm-select{width:100%;min-height:42px;border:1px solid #ddd6f3;border-radius:12px;padding:0 14px;background:#fff;box-shadow:none}
			.fa-tm-input:focus,.fa-tm-select:focus{border-color:#7c3aed;box-shadow:0 0 0 3px rgba(124,58,237,.10);outline:none}
			.fa-tm-2col{display:grid;grid-template-columns:1fr 1fr;gap:12px}
			.fa-tm-3col{display:grid;grid-template-columns:1fr 180px 1fr;gap:12px}
			.fa-tm-check{display:flex;align-items:center;gap:10px;margin-top:10px}
			.fa-tm-check input[type="checkbox"]{margin:0}
			.fa-tm-subcard{padding:15px;border:1px solid #eee8fb;border-radius:14px;background:#fcfbff}
			.fa-tm-subcard h3{margin:0 0 14px;font-size:15px}
			.fa-tm-list{display:flex;flex-direction:column;gap:12px}
			.fa-tm-item{border:1px solid #ebe4fb;border-radius:14px;padding:14px;background:#fff}
			.fa-tm-item-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:10px}
			.fa-tm-item-title{font-size:15px;font-weight:700;color:#2c1b4e;line-height:1.8}
			.fa-tm-item-title.empty{color:#8a8fa3;font-weight:500}
			.fa-tm-badges{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}
			.fa-tm-badge{display:inline-flex;align-items:center;justify-content:center;min-height:28px;padding:0 10px;border-radius:999px;font-size:12px;font-weight:700;background:#f4efff;color:#6d28d9}
			.fa-tm-badge.active{background:#ecfdf3;color:#15803d}
			.fa-tm-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
			.fa-tm-btn{display:inline-flex;align-items:center;justify-content:center;min-height:36px;padding:0 12px;border:none;border-radius:10px;text-decoration:none;cursor:pointer;font-size:13px;font-weight:700;box-shadow:none}
			.fa-tm-btn-purple{background:#6d28d9;color:#fff}
			.fa-tm-btn-purple:hover{background:#5b21b6;color:#fff}
			.fa-tm-btn-soft{background:#f5f3ff;color:#6d28d9}
			.fa-tm-btn-soft:hover{background:#ede9fe;color:#5b21b6}
			.fa-tm-btn-red{background:#fef2f2;color:#dc2626}
			.fa-tm-btn-red:hover{background:#fee2e2;color:#b91c1c}
			.fa-tm-btn-yellow{background:#fff7ed;color:#c2410c}
			.fa-tm-btn-yellow:hover{background:#ffedd5;color:#9a3412}
			.fa-tm-note{font-size:12px;color:#6b7280;margin-top:6px;line-height:1.9}
			.fa-tm-submit-row{display:flex;flex-wrap:wrap;gap:10px;margin-top:18px}
			.fa-tm-stats-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px}
			.fa-tm-stat{background:#faf8ff;border:1px solid #ece7f6;border-radius:10px;padding:10px 12px;font-size:12px;color:#4b5563;line-height:1.8}
			.fa-tm-stat strong{color:#1f1435}
			@media (max-width:1100px){.fa-tm-layout{grid-template-columns:1fr}}
			@media (max-width:780px){.fa-tm-2col,.fa-tm-3col,.fa-tm-stats-grid{grid-template-columns:1fr}}
		</style>

		<div class="fa-tm-layout">
			<div class="fa-tm-card">
				<h2><?php echo $is_edit_mode ? 'ویرایش مودال' : 'مودال جدید'; ?></h2>

				<form method="post" action="">
					<?php wp_nonce_field( fa_tm_nonce_action(), fa_tm_nonce_name() ); ?>
					<input type="hidden" name="fa_tm_action" value="save_modal">
					<input type="hidden" name="fa_tm_post_id" value="<?php echo (int) $current['ID']; ?>">

					<div class="fa-tm-field">
						<label for="fa_tm_title">عنوان مودال <span style="font-weight:400;color:#6b7280;">(اختیاری)</span></label>
						<input id="fa_tm_title" type="text" class="fa-tm-input" name="fa_tm[title]" value="<?php echo esc_attr( $current['title'] ); ?>" placeholder="مثال: اطلاعیه">
					</div>

					<div class="fa-tm-field">
						<label>متن مودال</label>
						<?php
						wp_editor(
							$meta['content'],
							'fa_tm_content_editor',
							array(
								'textarea_name' => 'fa_tm[content]',
								'media_buttons' => false,
								'textarea_rows' => 12,
								'teeny'         => false,
								'quicktags'     => true,
								'tinymce'       => array(
									'branding' => false,
									'height'   => 260,
								),
							)
						);
						?>
					</div>

					<div class="fa-tm-2col">
						<div class="fa-tm-field">
							<label>سایز فونت متن</label>
							<input type="number" min="10" max="40" class="fa-tm-input" name="fa_tm[font_size]" value="<?php echo esc_attr( $meta['font_size'] ); ?>">
							<div class="fa-tm-note">پیش‌فرض: ۱۵ پیکسل</div>
						</div>

						<div class="fa-tm-field">
							<label>رنگ فونت متن</label>
							<input type="color" class="fa-tm-input" style="padding:6px 8px;min-height:42px;" name="fa_tm[font_color]" value="<?php echo esc_attr( $meta['font_color'] ); ?>">
							<div class="fa-tm-note">پیش‌فرض: مشکی</div>
						</div>
					</div>

					<div class="fa-tm-field">
						<label>زمان نمایش پس از بارگذاری کامل صفحه</label>
						<div class="fa-tm-3col">
							<input type="number" min="0" class="fa-tm-input" name="fa_tm[delay_value]" value="<?php echo esc_attr( $meta['delay_value'] ); ?>">

							<select class="fa-tm-select" name="fa_tm[delay_unit]">
								<option value="seconds" <?php selected( $meta['delay_unit'], 'seconds' ); ?>>ثانیه</option>
								<option value="minutes" <?php selected( $meta['delay_unit'], 'minutes' ); ?>>دقیقه</option>
							</select>

							<select class="fa-tm-select" name="fa_tm[audience]">
								<option value="all" <?php selected( $meta['audience'], 'all' ); ?>>نمایش برای همه کاربران</option>
								<option value="logged_in" <?php selected( $meta['audience'], 'logged_in' ); ?>>فقط کاربران لاگین‌شده</option>
								<option value="logged_out" <?php selected( $meta['audience'], 'logged_out' ); ?>>فقط کاربران لاگین‌نشده</option>
							</select>
						</div>
					</div>

					<div class="fa-tm-field">
						<label>نمایش روی دستگاه</label>
						<select class="fa-tm-select" name="fa_tm[device_target]">
							<option value="all" <?php selected( $meta['device_target'], 'all' ); ?>>همه دستگاه‌ها</option>
							<option value="desktop" <?php selected( $meta['device_target'], 'desktop' ); ?>>فقط دسکتاپ</option>
							<option value="tablet" <?php selected( $meta['device_target'], 'tablet' ); ?>>فقط تبلت</option>
							<option value="mobile" <?php selected( $meta['device_target'], 'mobile' ); ?>>فقط موبایل</option>
							<option value="desktop_tablet" <?php selected( $meta['device_target'], 'desktop_tablet' ); ?>>دسکتاپ و تبلت</option>
							<option value="tablet_mobile" <?php selected( $meta['device_target'], 'tablet_mobile' ); ?>>تبلت و موبایل</option>
							<option value="desktop_mobile" <?php selected( $meta['device_target'], 'desktop_mobile' ); ?>>دسکتاپ و موبایل</option>
						</select>
					</div>

					<div class="fa-tm-field">
						<label>تعداد نمایش در هر سشن</label>
						<select class="fa-tm-select" name="fa_tm[session_show_limit]">
							<option value="1" <?php selected( $meta['session_show_limit'], 1 ); ?>>۱ بار</option>
							<option value="2" <?php selected( $meta['session_show_limit'], 2 ); ?>>۲ بار</option>
							<option value="3" <?php selected( $meta['session_show_limit'], 3 ); ?>>۳ بار</option>
							<option value="4" <?php selected( $meta['session_show_limit'], 4 ); ?>>۴ بار</option>
							<option value="5" <?php selected( $meta['session_show_limit'], 5 ); ?>>۵ بار</option>
						</select>
						<div class="fa-tm-note">پیش‌فرض: ۱ بار در هر سشن</div>
					</div>

					<div class="fa-tm-field">
						<label class="fa-tm-check">
							<input type="checkbox" name="fa_tm[schedule_enabled]" value="1" <?php checked( $meta['schedule_enabled'], 1 ); ?>>
							<span>زمان‌بندی تاریخی فعال باشد</span>
						</label>

						<div class="fa-tm-note">اگر فعال شود، بازه شروع و پایان تاریخی بررسی می‌شود.</div>

						<div class="fa-tm-2col" style="margin-top:10px;">
							<div>
								<label>شروع نمایش</label>
								<input type="datetime-local" class="fa-tm-input" name="fa_tm[start_datetime]" value="<?php echo esc_attr( $meta['start_datetime'] ); ?>">
							</div>
							<div>
								<label>پایان نمایش</label>
								<input type="datetime-local" class="fa-tm-input" name="fa_tm[end_datetime]" value="<?php echo esc_attr( $meta['end_datetime'] ); ?>">
							</div>
						</div>
					</div>

					<div class="fa-tm-field">
						<label class="fa-tm-check">
							<input type="checkbox" name="fa_tm[daily_hour_enabled]" value="1" <?php checked( $meta['daily_hour_enabled'], 1 ); ?>>
							<span>نمایش فقط در ساعت‌های مشخص</span>
						</label>

						<div class="fa-tm-note">اگر فعال شود، مودال فقط در بازه ساعتی انتخاب‌شده نمایش داده می‌شود.</div>

						<div class="fa-tm-2col" style="margin-top:10px;">
							<div>
								<label>از ساعت</label>
								<input type="time" class="fa-tm-input" name="fa_tm[daily_hour_start]" value="<?php echo esc_attr( $meta['daily_hour_start'] ); ?>">
							</div>
							<div>
								<label>تا ساعت</label>
								<input type="time" class="fa-tm-input" name="fa_tm[daily_hour_end]" value="<?php echo esc_attr( $meta['daily_hour_end'] ); ?>">
							</div>
						</div>
					</div>

					<div class="fa-tm-field">
						<label class="fa-tm-check">
							<input type="checkbox" name="fa_tm[auto_close_enabled]" value="1" <?php checked( $meta['auto_close_enabled'], 1 ); ?>>
							<span>بستن خودکار مودال بعد از نمایش</span>
						</label>

						<div class="fa-tm-note">به‌صورت پیش‌فرض خاموش است و مودال باز می‌ماند.</div>

						<div class="fa-tm-2col" style="margin-top:10px;">
							<div>
								<label>بعد از</label>
								<input type="number" min="0" class="fa-tm-input" name="fa_tm[auto_close_value]" value="<?php echo esc_attr( $meta['auto_close_value'] ); ?>">
							</div>
							<div>
								<label>واحد</label>
								<select class="fa-tm-select" name="fa_tm[auto_close_unit]">
									<option value="seconds" <?php selected( $meta['auto_close_unit'], 'seconds' ); ?>>ثانیه</option>
									<option value="minutes" <?php selected( $meta['auto_close_unit'], 'minutes' ); ?>>دقیقه</option>
								</select>
							</div>
						</div>
					</div>

					<div class="fa-tm-2col">
						<div class="fa-tm-subcard">
							<h3>دکمه اول</h3>

							<div class="fa-tm-field">
								<label>متن دکمه</label>
								<input type="text" class="fa-tm-input" name="fa_tm[btn1_text]" value="<?php echo esc_attr( $meta['btn1_text'] ); ?>">
							</div>

							<div class="fa-tm-field">
								<label>لینک دکمه</label>
								<input type="url" class="fa-tm-input" name="fa_tm[btn1_url]" value="<?php echo esc_attr( $meta['btn1_url'] ); ?>" placeholder="https://example.com">
							</div>

							<label class="fa-tm-check">
								<input type="checkbox" name="fa_tm[btn1_new_tab]" value="1" <?php checked( $meta['btn1_new_tab'], 1 ); ?>>
								<span>در تب جدید باز شود</span>
							</label>
						</div>

						<div class="fa-tm-subcard">
							<h3>دکمه دوم</h3>

							<div class="fa-tm-field">
								<label>متن دکمه</label>
								<input type="text" class="fa-tm-input" name="fa_tm[btn2_text]" value="<?php echo esc_attr( $meta['btn2_text'] ); ?>">
							</div>

							<div class="fa-tm-field">
								<label>لینک دکمه</label>
								<input type="url" class="fa-tm-input" name="fa_tm[btn2_url]" value="<?php echo esc_attr( $meta['btn2_url'] ); ?>" placeholder="https://example.com">
							</div>

							<label class="fa-tm-check">
								<input type="checkbox" name="fa_tm[btn2_new_tab]" value="1" <?php checked( $meta['btn2_new_tab'], 1 ); ?>>
								<span>در تب جدید باز شود</span>
							</label>
						</div>
					</div>

					<div class="fa-tm-submit-row">
						<button type="submit" class="fa-tm-btn fa-tm-btn-purple">
							<?php echo $is_edit_mode ? 'ذخیره تغییرات' : 'ذخیره مودال'; ?>
						</button>

						<label class="fa-tm-check" style="margin:0 8px 0 0;">
							<input type="checkbox" name="fa_tm_set_active" value="1" <?php checked( $current['ID'] > 0 && $active_id === $current['ID'] ); ?>>
							<span>همین مودال بعد از ذخیره فعال شود</span>
						</label>

						<?php if ( $is_edit_mode ) : ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=fa-text-modal-manager' ) ); ?>" class="fa-tm-btn fa-tm-btn-soft">مودال جدید</a>
						<?php endif; ?>
					</div>
				</form>
			</div>

			<div class="fa-tm-card">
				<h2>مودال‌های ذخیره‌شده</h2>

				<?php if ( empty( $modals ) ) : ?>
					<div class="fa-tm-note">هنوز هیچ مودالی ذخیره نشده است.</div>
				<?php else : ?>
					<div class="fa-tm-list">
						<?php foreach ( $modals as $modal ) : ?>
							<?php
							$item_meta = fa_tm_get_modal_meta( $modal->ID );
							$is_active = ( $active_id === (int) $modal->ID );
							?>
							<div class="fa-tm-item">
								<div class="fa-tm-item-top">
									<div>
										<div class="fa-tm-item-title <?php echo trim( $modal->post_title ) === '' ? 'empty' : ''; ?>">
											<?php echo trim( $modal->post_title ) !== '' ? esc_html( $modal->post_title ) : 'بدون عنوان'; ?>
										</div>

										<div class="fa-tm-badges">
											<span class="fa-tm-badge <?php echo $is_active ? 'active' : ''; ?>">
												<?php echo $is_active ? 'فعال' : 'غیرفعال'; ?>
											</span>

											<span class="fa-tm-badge">
												<?php
												if ( $item_meta['audience'] === 'logged_in' ) {
													echo 'فقط لاگین‌شده';
												} elseif ( $item_meta['audience'] === 'logged_out' ) {
													echo 'فقط مهمان';
												} else {
													echo 'همه کاربران';
												}
												?>
											</span>

											<span class="fa-tm-badge">
												<?php
												$map = array(
													'all'            => 'همه دستگاه‌ها',
													'desktop'        => 'فقط دسکتاپ',
													'tablet'         => 'فقط تبلت',
													'mobile'         => 'فقط موبایل',
													'desktop_tablet' => 'دسکتاپ و تبلت',
													'tablet_mobile'  => 'تبلت و موبایل',
													'desktop_mobile' => 'دسکتاپ و موبایل',
												);

												echo esc_html( isset( $map[ $item_meta['device_target'] ] ) ? $map[ $item_meta['device_target'] ] : 'همه دستگاه‌ها' );
												?>
											</span>
										</div>
									</div>
								</div>

								<div class="fa-tm-note">
									تاخیر نمایش:
									<?php echo (int) $item_meta['delay_value']; ?>
									<?php echo $item_meta['delay_unit'] === 'minutes' ? 'دقیقه' : 'ثانیه'; ?>
									|
									تعداد نمایش هر سشن:
									<?php echo (int) $item_meta['session_show_limit']; ?>
									|
									فونت:
									<?php echo (int) $item_meta['font_size']; ?>px
								</div>

								<div class="fa-tm-stats-grid">
									<div class="fa-tm-stat">تعداد نمایش: <strong><?php echo (int) $item_meta['impressions']; ?></strong></div>
									<div class="fa-tm-stat">تعداد بستن: <strong><?php echo (int) $item_meta['close_count']; ?></strong></div>
									<div class="fa-tm-stat">کلیک دکمه اول: <strong><?php echo (int) $item_meta['btn1_clicks']; ?></strong></div>
									<div class="fa-tm-stat">کلیک دکمه دوم: <strong><?php echo (int) $item_meta['btn2_clicks']; ?></strong></div>
								</div>

								<div class="fa-tm-actions">
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=fa-text-modal-manager&edit_modal=' . $modal->ID ) ); ?>" class="fa-tm-btn fa-tm-btn-soft">ویرایش</a>

									<?php if ( ! $is_active ) : ?>
										<form method="post" action="" style="display:inline;">
											<?php wp_nonce_field( fa_tm_nonce_action(), fa_tm_nonce_name() ); ?>
											<input type="hidden" name="fa_tm_action" value="set_active">
											<input type="hidden" name="fa_tm_post_id" value="<?php echo (int) $modal->ID; ?>">
											<button type="submit" class="fa-tm-btn fa-tm-btn-purple">فعال‌سازی</button>
										</form>
									<?php else : ?>
										<form method="post" action="" style="display:inline;">
											<?php wp_nonce_field( fa_tm_nonce_action(), fa_tm_nonce_name() ); ?>
											<input type="hidden" name="fa_tm_action" value="deactivate_active">
											<button type="submit" class="fa-tm-btn fa-tm-btn-yellow">غیرفعال کردن</button>
										</form>
									<?php endif; ?>

									<form method="post" action="" style="display:inline;" onsubmit="return confirm('این مودال حذف شود؟');">
										<?php wp_nonce_field( fa_tm_nonce_action(), fa_tm_nonce_name() ); ?>
										<input type="hidden" name="fa_tm_action" value="delete_modal">
										<input type="hidden" name="fa_tm_post_id" value="<?php echo (int) $modal->ID; ?>">
										<button type="submit" class="fa-tm-btn fa-tm-btn-red">حذف</button>
									</form>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="fa-tm-note" style="margin-top:14px;">
					مودال در مسیرهای حساس زیر نمایش داده نمی‌شود:
					/wp-admin/ ، /nw-fs-lg-as-ch/ ، /cart/ ، /checkout/ ، /profile/ ، /panel/
				</div>
			</div>
		</div>
	</div>
	<?php
}

/* =========================
 * منطق فرانت
 * ========================= */

function fa_tm_is_now_in_schedule( $meta ) {
	if ( empty( $meta['schedule_enabled'] ) ) {
		return true;
	}

	$tz  = wp_timezone();
	$now = new DateTime( 'now', $tz );

	if ( ! empty( $meta['start_datetime'] ) ) {
		try {
			$start = new DateTime( $meta['start_datetime'], $tz );

			if ( $now < $start ) {
				return false;
			}
		} catch ( Exception $e ) {
			return true;
		}
	}

	if ( ! empty( $meta['end_datetime'] ) ) {
		try {
			$end = new DateTime( $meta['end_datetime'], $tz );

			if ( $now > $end ) {
				return false;
			}
		} catch ( Exception $e ) {
			return true;
		}
	}

	return true;
}

function fa_tm_is_now_in_daily_hour_window( $meta ) {
	if ( empty( $meta['daily_hour_enabled'] ) ) {
		return true;
	}

	$start = trim( (string) $meta['daily_hour_start'] );
	$end   = trim( (string) $meta['daily_hour_end'] );

	if ( $start === '' || $end === '' ) {
		return true;
	}

	if ( ! preg_match( '/^\d{2}:\d{2}$/', $start ) || ! preg_match( '/^\d{2}:\d{2}$/', $end ) ) {
		return true;
	}

	$tz     = wp_timezone();
	$now    = new DateTime( 'now', $tz );
	$today  = $now->format( 'Y-m-d' );
	$now_ts = $now->getTimestamp();

	try {
		$start_dt = new DateTime( $today . ' ' . $start . ':00', $tz );
		$end_dt   = new DateTime( $today . ' ' . $end . ':00', $tz );

		$start_ts = $start_dt->getTimestamp();
		$end_ts   = $end_dt->getTimestamp();

		if ( $start_ts === $end_ts ) {
			return true;
		}

		if ( $start_ts < $end_ts ) {
			return ( $now_ts >= $start_ts && $now_ts <= $end_ts );
		}

		return ( $now_ts >= $start_ts || $now_ts <= $end_ts );
	} catch ( Exception $e ) {
		return true;
	}
}

function fa_tm_audience_allows( $meta ) {
	if ( $meta['audience'] === 'logged_in' && ! is_user_logged_in() ) {
		return false;
	}

	if ( $meta['audience'] === 'logged_out' && is_user_logged_in() ) {
		return false;
	}

	return true;
}

function fa_tm_is_sensitive_path() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path = wp_parse_url( $uri, PHP_URL_PATH );
	$path = is_string( $path ) ? trailingslashit( strtolower( $path ) ) : '/';

	$sensitive_paths = array(
		'/wp-admin/',
		'/nw-fs-lg-as-ch/',
		'/cart/',
		'/checkout/',
		'/profile/',
		'/panel/',
	);

	foreach ( $sensitive_paths as $sensitive ) {
		if ( strpos( $path, strtolower( $sensitive ) ) === 0 ) {
			return true;
		}
	}

	return false;
}

add_action( 'wp_footer', 'fa_tm_render_active_modal_front' );

function fa_tm_render_active_modal_front() {
	if ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() || is_robots() || is_trackback() ) {
		return;
	}

	if ( fa_tm_is_sensitive_path() ) {
		return;
	}

	$active_id = fa_tm_get_active_modal_id();

	if ( $active_id <= 0 ) {
		return;
	}

	$post = get_post( $active_id );

	if ( ! $post || $post->post_type !== fa_tm_post_type() || $post->post_status !== 'publish' ) {
		return;
	}

	$meta = fa_tm_get_modal_meta( $active_id );

	if ( ! fa_tm_audience_allows( $meta ) ) {
		return;
	}

	if ( ! fa_tm_is_now_in_schedule( $meta ) ) {
		return;
	}

	if ( ! fa_tm_is_now_in_daily_hour_window( $meta ) ) {
		return;
	}

	$content_plain = trim( wp_strip_all_tags( $meta['content'] ) );
	$title_plain   = trim( $post->post_title );

	if ( $content_plain === '' && $title_plain === '' ) {
		return;
	}

	$delay_ms = ( $meta['delay_unit'] === 'minutes' )
		? ( absint( $meta['delay_value'] ) * 60 * 1000 )
		: ( absint( $meta['delay_value'] ) * 1000 );

	$auto_close_ms = 0;

	if ( ! empty( $meta['auto_close_enabled'] ) && absint( $meta['auto_close_value'] ) > 0 ) {
		$auto_close_ms = ( $meta['auto_close_unit'] === 'minutes' )
			? ( absint( $meta['auto_close_value'] ) * 60 * 1000 )
			: ( absint( $meta['auto_close_value'] ) * 1000 );
	}

	$btn1_ok       = ( trim( $meta['btn1_text'] ) !== '' && trim( $meta['btn1_url'] ) !== '' );
	$btn2_ok       = ( trim( $meta['btn2_text'] ) !== '' && trim( $meta['btn2_url'] ) !== '' );
	$font_size     = max( 10, min( 40, absint( $meta['font_size'] ) ) );
	$font_color    = fa_tm_sanitize_hex_color( $meta['font_color'], '#000000' );
	$session_limit = max( 1, min( 5, absint( $meta['session_show_limit'] ) ) );
	?>
	<div
		id="faTextModalOverlay"
		class="fa-text-modal-overlay"
		aria-hidden="true"
		data-device-target="<?php echo esc_attr( $meta['device_target'] ); ?>"
		data-modal-id="<?php echo (int) $active_id; ?>"
		data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
		data-session-limit="<?php echo (int) $session_limit; ?>"
		data-auto-close-ms="<?php echo (int) $auto_close_ms; ?>"
	>
		<div class="fa-text-modal-box" role="dialog" aria-modal="true" aria-labelledby="faTextModalTitle">
			<div class="fa-text-modal-header <?php echo $title_plain === '' ? 'is-no-title' : ''; ?>">
				<?php if ( $title_plain !== '' ) : ?>
					<div class="fa-text-modal-title" id="faTextModalTitle">
						<?php echo esc_html( $post->post_title ); ?>
					</div>
				<?php else : ?>
					<div class="fa-text-modal-title-spacer"></div>
				<?php endif; ?>

				<button type="button" class="fa-text-modal-close" id="faTextModalClose" aria-label="بستن">
					<span>×</span>
				</button>
			</div>

			<div class="fa-text-modal-content" style="font-size:<?php echo (int) $font_size; ?>px;color:<?php echo esc_attr( $font_color ); ?>;">
				<?php echo wp_kses_post( wpautop( $meta['content'] ) ); ?>
			</div>

			<?php if ( $btn1_ok || $btn2_ok ) : ?>
				<div class="fa-text-modal-actions">
					<?php if ( $btn1_ok ) : ?>
						<a
							class="fa-text-modal-btn primary"
							data-track-button="btn1"
							href="<?php echo esc_url( $meta['btn1_url'] ); ?>"
							<?php echo ! empty( $meta['btn1_new_tab'] ) ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>
						>
							<?php echo esc_html( $meta['btn1_text'] ); ?>
						</a>
					<?php endif; ?>

					<?php if ( $btn2_ok ) : ?>
						<a
							class="fa-text-modal-btn secondary"
							data-track-button="btn2"
							href="<?php echo esc_url( $meta['btn2_url'] ); ?>"
							<?php echo ! empty( $meta['btn2_new_tab'] ) ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>
						>
							<?php echo esc_html( $meta['btn2_text'] ); ?>
						</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<style>
		.fa-text-modal-overlay{position:fixed;inset:0;z-index:999999;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(17,24,39,.52);backdrop-filter:blur(5px);-webkit-backdrop-filter:blur(5px);opacity:0;visibility:hidden;pointer-events:none;transition:opacity .42s ease,visibility .42s ease}
		.fa-text-modal-overlay.is-open{opacity:1;visibility:visible;pointer-events:auto}
		.fa-text-modal-box{position:relative;width:100%;max-width:620px;background:#fff;border-radius:12px;padding:18px;border:1px solid rgba(124,58,237,.12);box-shadow:0 30px 90px rgba(17,24,39,.23);transform:translateY(34px) scale(.92);opacity:0;filter:blur(1px);transition:transform .52s cubic-bezier(.18,.86,.22,1),opacity .52s ease,filter .52s ease}
		.fa-text-modal-overlay.is-open .fa-text-modal-box{transform:translateY(0) scale(1);opacity:1;filter:blur(0)}
		.fa-text-modal-header{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:12px}
		.fa-text-modal-header.is-no-title{margin-bottom:8px}
		.fa-text-modal-title{flex:1 1 auto;min-width:0;font-size:20px;font-weight:700;line-height:1.8;color:#24153f;margin:0;padding-top:4px}
		.fa-text-modal-title-spacer{flex:1 1 auto;min-height:1px}
		.fa-text-modal-close{position:relative;flex:0 0 auto;width:46px;height:46px;border:none;border-radius:10px;background:#fef2f2;color:#dc2626;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:31px;line-height:1;margin:0;transition:transform .18s ease,background .18s ease,color .18s ease}
		.fa-text-modal-close:hover{background:#fee2e2;color:#b91c1c!important;transform:scale(1.04)}
		.fa-text-modal-content{line-height:2.15;word-break:break-word}
		.fa-text-modal-content p{margin:0 0 10px}
		.fa-text-modal-content p:last-child{margin-bottom:0}
		.fa-text-modal-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:18px}
		.fa-text-modal-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 16px;border-radius:10px;text-decoration:none!important;font-size:13px;font-weight:700;transition:transform .18s ease,background .18s ease,box-shadow .18s ease}
		.fa-text-modal-btn.primary{background:#6d28d9;color:#fff!important;box-shadow:0 10px 24px rgba(109,40,217,.18)}
		.fa-text-modal-btn.primary:hover{background:#5b21b6;transform:translateY(-1px)}
		.fa-text-modal-btn.secondary{background:#fff;color:#6d28d9!important;border:1px solid #d8b4fe}
		.fa-text-modal-btn.secondary:hover{background:#faf5ff;transform:translateY(-1px)}
		body.fa-text-modal-open{overflow:hidden}
		@media (max-width:767px){
			.fa-text-modal-overlay{padding:12px}
			.fa-text-modal-box{padding:16px}
			.fa-text-modal-title{font-size:18px}
			.fa-text-modal-close{width:42px;height:42px;font-size:28px}
			.fa-text-modal-actions{flex-direction:column}
			.fa-text-modal-btn{width:100%}
		}
	</style>

	<script>
	(function(){
		var overlay  = document.getElementById('faTextModalOverlay');
		var closeBtn = document.getElementById('faTextModalClose');
		if (!overlay || !closeBtn) return;

		var delayMs = <?php echo (int) $delay_ms; ?>;
		var modalId = parseInt(overlay.getAttribute('data-modal-id') || '0', 10);
		var ajaxUrl = overlay.getAttribute('data-ajax-url') || '';
		var sessionLimit = parseInt(overlay.getAttribute('data-session-limit') || '1', 10);
		var autoCloseMs = parseInt(overlay.getAttribute('data-auto-close-ms') || '0', 10);
		var impressionTracked = false;
		var closeTracked = false;
		var autoCloseTimer = null;
		var sessionKey = 'fa_text_modal_seen_count_<?php echo (int) $active_id; ?>';

		function getDeviceType() {
			var w = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth;
			if (w <= 767) return 'mobile';
			if (w <= 1024) return 'tablet';
			return 'desktop';
		}

		function deviceAllowed() {
			var target = overlay.getAttribute('data-device-target') || 'all';
			var current = getDeviceType();

			if (target === 'all') return true;
			if (target === current) return true;
			if (target === 'desktop_tablet' && (current === 'desktop' || current === 'tablet')) return true;
			if (target === 'tablet_mobile' && (current === 'tablet' || current === 'mobile')) return true;
			if (target === 'desktop_mobile' && (current === 'desktop' || current === 'mobile')) return true;

			return false;
		}

		function getSessionCount() {
			try {
				var count = parseInt(sessionStorage.getItem(sessionKey) || '0', 10);
				return isNaN(count) ? 0 : count;
			} catch(e) {
				return 0;
			}
		}

		function setSessionCount(count) {
			try {
				sessionStorage.setItem(sessionKey, String(count));
			} catch(e) {}
		}

		function canShowBySession() {
			return getSessionCount() < sessionLimit;
		}

		function markSeen() {
			var count = getSessionCount();
			setSessionCount(count + 1);
		}

		function sendTrack(eventName) {
			if (!ajaxUrl || !modalId || !eventName) return;

			var formData = new FormData();
			formData.append('action', 'fa_tm_track_event');
			formData.append('modal_id', String(modalId));
			formData.append('event_name', eventName);

			try {
				if (navigator.sendBeacon) {
					var beaconData = new URLSearchParams();
					beaconData.append('action', 'fa_tm_track_event');
					beaconData.append('modal_id', String(modalId));
					beaconData.append('event_name', eventName);
					navigator.sendBeacon(ajaxUrl, beaconData);
					return;
				}
			} catch(e) {}

			try {
				fetch(ajaxUrl, {
					method: 'POST',
					body: formData,
					credentials: 'same-origin'
				});
			} catch(e) {}
		}

		function clearAutoCloseTimer() {
			if (autoCloseTimer) {
				clearTimeout(autoCloseTimer);
				autoCloseTimer = null;
			}
		}

		function openModal() {
			if (!deviceAllowed()) return;
			if (!canShowBySession()) return;

			overlay.classList.add('is-open');
			overlay.setAttribute('aria-hidden', 'false');
			document.body.classList.add('fa-text-modal-open');
			markSeen();

			impressionTracked = false;
			closeTracked = false;

			if (!impressionTracked) {
				impressionTracked = true;
				sendTrack('impression');
			}

			clearAutoCloseTimer();

			if (autoCloseMs > 0) {
				autoCloseTimer = setTimeout(function(){
					if (overlay.classList.contains('is-open')) {
						closeModal();
					}
				}, autoCloseMs);
			}
		}

		function closeModal() {
			overlay.classList.remove('is-open');
			overlay.setAttribute('aria-hidden', 'true');
			document.body.classList.remove('fa-text-modal-open');
			clearAutoCloseTimer();

			if (!closeTracked) {
				closeTracked = true;
				sendTrack('close');
			}
		}

		window.addEventListener('load', function(){
			window.setTimeout(openModal, delayMs);
		});

		closeBtn.addEventListener('click', function(e){
			e.preventDefault();
			closeModal();
		});

		overlay.addEventListener('click', function(e){
			if (e.target === overlay) {
				closeModal();
			}
		});

		document.addEventListener('keydown', function(e){
			if (e.key === 'Escape' && overlay.classList.contains('is-open')) {
				closeModal();
			}
		});

		var trackedButtons = overlay.querySelectorAll('[data-track-button]');

		if (trackedButtons.length) {
			trackedButtons.forEach(function(btn){
				btn.addEventListener('click', function(){
					var type = btn.getAttribute('data-track-button');

					if (type === 'btn1' || type === 'btn2') {
						sendTrack(type);
					}
				});
			});
		}
	})();
	</script>
	<?php
}

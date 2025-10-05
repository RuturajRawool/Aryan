<?php
/**
 * Admin utility functions
 */

/**
 * Get booking status badge HTML
 * 
 * @param string $status Booking status
 * @return string HTML badge
 */
function get_booking_status_badge($status) {
    $badge_class = '';
    
    switch (strtolower($status)) {
        case 'confirmed':
            $badge_class = 'success';
            break;
        case 'pending':
            $badge_class = 'warning';
            break;
        case 'cancelled':
            $badge_class = 'danger';
            break;
        default:
            $badge_class = 'secondary';
    }
    
    return '<span class="badge bg-' . $badge_class . '">' . ucfirst($status) . '</span>';
}

/**
 * Format date for display
 * 
 * @param string $date Date string
 * @param string $format Date format (default: M j, Y)
 * @return string Formatted date
 */
function format_date($date, $format = 'M j, Y') {
    if (empty($date) || $date === '0000-00-00') {
        return 'N/A';
    }
    
    $date_obj = new DateTime($date);
    return $date_obj->format($format);
}

/**
 * Get pagination HTML
 * 
 * @param int $current_page Current page number
 * @param int $total_pages Total number of pages
 * @param array $query_params Additional query parameters
 * @return string HTML pagination
 */
function get_pagination($current_page, $total_pages, $query_params = []) {
    if ($total_pages <= 1) {
        return '';
    }
    
    $html = '<nav aria-label="Page navigation">';
    $html .= '<ul class="pagination justify-content-center">';
    
    // Previous button
    $prev_disabled = $current_page <= 1 ? ' disabled' : '';
    $prev_page = max(1, $current_page - 1);
    $html .= '<li class="page-item' . $prev_disabled . '">';
    $html .= '<a class="page-link" href="' . get_pagination_url($prev_page, $query_params) . '" aria-label="Previous">';
    $html .= '<span aria-hidden="true">&laquo;</span>';
    $html .= '</a></li>';
    
    // Page numbers
    $start = max(1, $current_page - 2);
    $end = min($total_pages, $current_page + 2);
    
    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . get_pagination_url(1, $query_params) . '">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        $active = $i == $current_page ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . get_pagination_url($i, $query_params) . '">' . $i . '</a></li>';
    }
    
    if ($end < $total_pages) {
        if ($end < $total_pages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . get_pagination_url($total_pages, $query_params) . '">' . $total_pages . '</a></li>';
    }
    
    // Next button
    $next_disabled = $current_page >= $total_pages ? ' disabled' : '';
    $next_page = min($total_pages, $current_page + 1);
    $html .= '<li class="page-item' . $next_disabled . '">';
    $html .= '<a class="page-link" href="' . get_pagination_url($next_page, $query_params) . '" aria-label="Next">';
    $html .= '<span aria-hidden="true">&raquo;</span>';
    $html .= '</a></li>';
    
    $html .= '</ul></nav>';
    return $html;
}

/**
 * Get URL for pagination
 * 
 * @param int $page Page number
 * @param array $query_params Additional query parameters
 * @return string URL
 */
function get_pagination_url($page, $query_params = []) {
    $query_params['page'] = $page;
    return '?' . http_build_query($query_params);
}

/**
 * Sanitize input data
 * 
 * @param mixed $data Input data
 * @return mixed Sanitized data
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    
    return $data;
}

/**
 * Redirect with success message
 * 
 * @param string $url Redirect URL
 * @param string $message Success message
 * @return void
 */
function redirect_with_success($url, $message) {
    $separator = (parse_url($url, PHP_URL_QUERY) == NULL) ? '?' : '&';
    $redirect_url = $url . $separator . 'success=' . urlencode($message);
    header('Location: ' . $redirect_url);
    exit();
}

/**
 * Check if current user is admin
 * 
 * @return bool
 */
function is_admin_user() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Require admin access
 * 
 * @return void
 */
function require_admin() {
    if (!is_admin_user()) {
        header('Location: login.php');
        exit();
    }
}
?>

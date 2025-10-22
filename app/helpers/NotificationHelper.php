<?php
/**
 * Helper de Notificaciones
 * Obtiene notificaciones del sistema en tiempo real
 */

class NotificationHelper {

    /**
     * Obtiene productos con stock bajo
     */
    public static function getLowStockCount() {
        try {
            $db = new Database();
            $sql = "SELECT COUNT(*) FROM productos WHERE stock <= stock_minimo AND stock > 0";
            return $db->count($sql);
        } catch (Exception $e) {
            error_log('Error obteniendo productos con stock bajo: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtiene productos sin stock
     */
    public static function getOutOfStockCount() {
        try {
            $db = new Database();
            $sql = "SELECT COUNT(*) FROM productos WHERE stock = 0";
            return $db->count($sql);
        } catch (Exception $e) {
            error_log('Error obteniendo productos sin stock: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtiene cotizaciones pendientes
     */
    public static function getPendingQuotationsCount() {
        try {
            $db = new Database();
            $sql = "SELECT COUNT(*) FROM cotizaciones WHERE estado = 'pendiente'";
            return $db->count($sql);
        } catch (Exception $e) {
            error_log('Error obteniendo cotizaciones pendientes: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtiene el total de notificaciones
     */
    public static function getTotalNotifications() {
        return self::getLowStockCount() +
               self::getOutOfStockCount() +
               self::getPendingQuotationsCount();
    }

    /**
     * Obtiene todas las notificaciones formateadas
     */
    public static function getAllNotifications() {
        $notifications = [];

        // Productos con stock bajo
        $lowStock = self::getLowStockCount();
        if ($lowStock > 0) {
            $notifications[] = [
                'type' => 'warning',
                'icon' => 'bi-exclamation-triangle',
                'message' => "$lowStock producto(s) con stock bajo",
                'url' => url('/productos?filtro=stock_bajo')
            ];
        }

        // Productos sin stock
        $outOfStock = self::getOutOfStockCount();
        if ($outOfStock > 0) {
            $notifications[] = [
                'type' => 'danger',
                'icon' => 'bi-x-circle',
                'message' => "$outOfStock producto(s) sin stock",
                'url' => url('/productos?filtro=sin_stock')
            ];
        }

        // Cotizaciones pendientes
        $pending = self::getPendingQuotationsCount();
        if ($pending > 0) {
            $notifications[] = [
                'type' => 'info',
                'icon' => 'bi-clock',
                'message' => "$pending cotización(es) pendiente(s)",
                'url' => url('/cotizaciones?estado=pendiente')
            ];
        }

        return $notifications;
    }
}

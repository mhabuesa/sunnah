<style>
    .customer-sidebar {
        background: #fff;
        border: 1px solid #eee;
        border-radius: 12px;
        box-shadow: 0 5px 25px rgba(0, 0, 0, .04);
        overflow: hidden;
    }

    .customer-profile {
        padding: 24px 18px;
        text-align: center;
    }

    .customer-profile h4 {
        color: #222;
        font-size: 18px;
        margin: 0;
    }

    .customer-profile p {
        color: #777;
        font-size: 13px;
        margin: 6px 0 0;
        overflow-wrap: anywhere;
    }

    .customer-menu {
        border-top: 1px solid #eee;
        padding: 10px 12px 15px;
    }

    .customer-menu form {
        margin: 0;
    }

    .customer-menu-item {
        align-items: center;
        background: transparent;
        border: 0;
        border-radius: 7px;
        color: #555;
        display: flex;
        font-size: 15px;
        font-weight: 500;
        gap: 13px;
        margin-bottom: 3px;
        padding: 12px 14px;
        text-align: left;
        text-decoration: none;
        transition: .2s ease;
        width: 100%;
    }

    .customer-menu-item:hover,
    .customer-menu-item.active {
        background: #e5f7f3;
        color: #0dab91;
    }

    .menu-icon {
        text-align: center;
        width: 22px;
    }

    .customer-content {
        min-width: 0;
    }

    .dashboard-header,
    .dashboard-card,
    .dashboard-stat-card {
        background: #fff;
        border: 1px solid #eee;
        border-radius: 12px;
        box-shadow: 0 5px 25px rgba(0, 0, 0, .03);
    }

    .dashboard-header {
        margin-bottom: 20px;
        padding: 24px;
    }

    .dashboard-header h2 {
        color: #222;
        font-size: 24px;
        margin: 0 0 5px;
    }

    .dashboard-header p,
    .dashboard-card-header p {
        color: #777;
        font-size: 14px;
        margin: 0;
    }

    .dashboard-card {
        padding: 22px;
    }

    .dashboard-card-header {
        align-items: center;
        display: flex;
        justify-content: space-between;
        margin-bottom: 18px;
    }

    .dashboard-card-header h3 {
        color: #222;
        font-size: 19px;
        margin: 0 0 4px;
    }

    .dashboard-stat-card {
        align-items: center;
        display: flex;
        gap: 14px;
        height: 100%;
        padding: 18px;
    }

    .dashboard-stat-card h3 {
        font-size: 23px;
        margin: 0;
    }

    .dashboard-stat-card p {
        color: #777;
        font-size: 13px;
        margin: 2px 0 0;
    }

    .stat-icon {
        align-items: center;
        background: #e7f8f4;
        border-radius: 9px;
        color: #0dab91;
        display: flex;
        height: 44px;
        justify-content: center;
        width: 44px;
    }

    .dashboard-card-header .view-all-btn {
        color: #0dab91;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
    }

    .customer-order-table {
        margin: 0;
        min-width: 700px;
    }

    .customer-order-table th,
    .customer-order-table td {
        padding: 12px 10px;
        vertical-align: middle;
    }

    .customer-order-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    @media (max-width: 991px) {
        .customer-sidebar {
            margin-bottom: 4px;
        }
    }

    @media (max-width: 767px) {
        .dashboard-card {
            padding: 16px;
        }

        .dashboard-header {
            padding: 18px;
        }
    }
</style>

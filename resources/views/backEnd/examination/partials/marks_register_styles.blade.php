<style>
    .marks-register-criteria .primary_input,
    .marks-register-criteria .form-control {
        width: 100%;
    }
    .marks-register-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .marks-register-table {
        min-width: 100%;
        width: max-content;
        table-layout: auto;
    }
    .marks-register-table th,
    .marks-register-table td {
        vertical-align: middle;
        white-space: nowrap;
    }
    .marks-register-table .marks_input {
        min-width: 84px;
        max-width: 110px;
        min-height: 42px;
    }
    .marks-register-table .student-name {
        white-space: nowrap;
        min-width: 220px;
    }
    .marks-part-max {
        display: block;
        color: #7a7f9a;
        font-size: 11px;
        margin-top: 4px;
    }
    .marks-bulk-box {
        border: 1px solid #e4e8f3;
        border-radius: 8px;
        padding: 16px 18px;
        margin-top: 18px;
        background: #f8faff;
    }
    .marks-bulk-box h4 {
        margin: 0 0 6px;
        font-size: 16px;
    }
    .marks-bulk-box p {
        margin: 0 0 12px;
        color: #5d6580;
    }
    .marks-bulk-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }
    .marks-bulk-actions input[type="file"] {
        max-width: 280px;
    }
    .marks-save-bar {
        position: sticky;
        bottom: 0;
        background: #fff;
        padding: 12px 0 4px;
        z-index: 2;
    }
    .marks-status {
        display: inline-block;
        border-radius: 20px;
        padding: 4px 10px;
        font-size: 12px;
        color: #fff;
    }
    .marks-status.present { background: #2dce89; }
    .marks-status.absent { background: #f5365c; }
    @media (max-width: 767px) {
        .marks-register-criteria .col-lg-3,
        .marks-register-criteria .col-lg-12 {
            margin-bottom: 12px;
        }
        .marks-register-criteria .text-right,
        .marks-register-actions {
            text-align: left !important;
        }
        .marks-register-criteria .primary-btn,
        .marks-save-bar .primary-btn {
            width: 100%;
        }
        .marks-register-table-wrap {
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .marks-register-table {
            display: table !important;
            width: max-content !important;
            min-width: 100%;
            table-layout: auto !important;
        }
        .marks-register-table thead {
            display: table-header-group !important;
        }
        .marks-register-table tbody {
            display: table-row-group !important;
        }
        .marks-register-table tr {
            display: table-row !important;
        }
        .marks-register-table th,
        .marks-register-table td {
            display: table-cell !important;
            white-space: nowrap;
        }
        .marks-register-table td:before {
            content: none !important;
            display: none !important;
        }
    }
</style>

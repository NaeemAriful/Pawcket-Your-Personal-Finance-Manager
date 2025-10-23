<?php
?>
<div class="dashboard-header mb-3">
    <div class="shimmer-effect"></div>
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <div class="header-content">
                    <h2 class="header-title"><i class="bi bi-graph-up"></i><?php echo $pageTitle; ?></h2>
                    <p class="header-subtitle"><?php echo $pageSubtitle; ?></p>
                </div>
            </div>
            <?php if(isset($showAddButton) && $showAddButton): ?>
            <div class="col-md-4 text-md-end text-center">
                <a href="<?php echo $addButtonLink; ?>" class="btn btn-add">
                    <i class="bi bi-plus-lg"></i><?php echo $addButtonText; ?>
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .dashboard-header {
        background: linear-gradient(135deg);
        background-size: 200% 200%;
        color: white;
        padding: 1rem 0;
        border-radius: 0.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        position: relative;
        overflow: hidden;
        animation: gradientShift 15s ease infinite;
        transition: all 0.3s ease;
        will-change: background-position;
    }
    
    @keyframes gradientShift {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }
    
    .shimmer-effect {
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(45deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.05) 50%, rgba(255,255,255,0) 100%);
        transform: rotate(30deg);
        animation: shimmer 7s infinite linear;
        z-index: 1;
        pointer-events: none;
        will-change: transform;
    }
    
    @keyframes shimmer {
        0% { transform: translateX(-30%) rotate(30deg); }
        100% { transform: translateX(30%) rotate(30deg); }
    }
    
    .dashboard-header::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        bottom: 0;
        left: 0;
        background: linear-gradient(135deg, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0) 100%);
        z-index: 1;
        opacity: 0.7;
        transition: opacity 0.3s ease;
    }
    
    .dashboard-header:hover::before {
        opacity: 1;
    }
    
    .header-content {
        position: relative;
        z-index: 2;
        transition: transform 0.3s ease;
    }
    
    .dashboard-header:hover .header-content {
        transform: translateY(-2px);
    }
    
    .header-title {
        font-weight: 600;
        margin-bottom: 0.25rem;
        font-size: 1.75rem;
        letter-spacing: -0.5px;
        display: flex;
        align-items: center;
    }
    
    .header-title i {
        background: rgba(255,255,255,0.2);
        padding: 0.4rem;
        border-radius: 0.25rem;
        margin-right: 0.75rem;
        font-size: 0.9em;
        transition: all 0.3s ease;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        animation: subtle-pulse 3s ease-in-out infinite;
        will-change: transform;
    }
    
    @keyframes subtle-pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.03); }
        100% { transform: scale(1); }
    }
    
    .dashboard-header:hover .header-title i {
        background: rgba(255,255,255,0.3);
        transform: scale(1.05);
        box-shadow: 0 3px 7px rgba(0,0,0,0.15);
        animation-play-state: paused;
    }
    
    .header-subtitle {
        opacity: 0.9;
        font-size: 0.95rem;
        margin-top: 0.25rem;
        margin-bottom: 0;
        max-width: 90%;
        font-weight: 300;
    }
    
    .btn-add {
        background: rgba(255,255,255,0.15);
        color: white;
        border: 1px solid rgba(255,255,255,0.3);
        border-radius: 0.375rem;
        padding: 0.5rem 1rem;
        font-weight: 500;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        position: relative;
        overflow: hidden;
    }
    
    .btn-add::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        transition: all 0.6s ease;
    }
    
    .btn-add:hover {
        background: white;
        color: #6a11cb;
        box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        transform: translateY(-2px);
    }
    
    .btn-add:hover::before {
        left: 100%;
    }
    
    .btn-add i {
        margin-right: 0.5rem;
        transition: transform 0.2s ease;
    }
    
    .btn-add:hover i {
        transform: rotate(90deg);
    }
    
    @media (max-width: 767.98px) {
        .dashboard-header {
            padding: 0.875rem 0;
            animation-duration: 20s;
        }
        
        .header-title {
            font-size: 1.4rem;
            text-align: center;
            justify-content: center;
        }
        
        .header-subtitle {
            text-align: center;
            margin: 0.25rem auto;
            max-width: 100%;
            font-size: 0.85rem;
        }
        
        .btn-add {
            margin-top: 0.75rem;
            display: inline-block;
            font-size: 0.85rem;
            padding: 0.4rem 0.875rem;
            transition: all 0.25s ease;
        }
        
        .header-title i {
            padding: 0.35rem;
            margin-right: 0.5rem;
            font-size: 0.85em;
        }
    }
    .btn-add {
    background: #6a11cb; /* solid purple background */
    color: white; /* white text */
    border: none;
}

.btn-add:hover {
    background: #8e2de2;
    color: white;
    box-shadow: 0 4px 10px rgba(0,0,0,0.15);
}
        .dashboard-header {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: white;
            padding: 2rem 0;
            border-radius: 0.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);}
.btn-add {
    position: relative;
    z-index: 2; /* ensure it’s above pseudo-elements */
}

            
</style>
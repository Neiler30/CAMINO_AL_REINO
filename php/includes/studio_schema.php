<?php
declare(strict_types=1);

// Called only by the CLI migration or the authenticated Command Center.
function studio_ensure_schema(mysqli $conn):void {
    $found=$conn->query("SHOW TABLES LIKE 'studio_%'");
    $missing=array_diff(['studio_agents','studio_operations','studio_dossiers','studio_revisions'],array_column($found->fetch_all(),0));
    if (!$missing) return;

$conn->query("CREATE TABLE IF NOT EXISTS studio_agents (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 alias VARCHAR(40) NOT NULL UNIQUE,
 specialty VARCHAR(32) NOT NULL,
 state VARCHAR(16) NOT NULL,
 created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS studio_operations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 started DATETIME(3) NOT NULL,
 agent VARCHAR(40) NOT NULL,
 tool VARCHAR(40) NOT NULL,
 transport VARCHAR(12) NOT NULL,
 book SMALLINT UNSIGNED NOT NULL,
 duration_ms DECIMAL(12,3) UNSIGNED NOT NULL,
 status VARCHAR(12) NOT NULL,
 result VARCHAR(180) NOT NULL,
 stages TEXT NOT NULL,
 INDEX by_status(status,id), INDEX by_tool(tool,id), INDEX by_agent(agent,id),
 INDEX by_transport(transport,id), INDEX by_time(started)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->query("CREATE TABLE IF NOT EXISTS studio_dossiers (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 book TINYINT UNSIGNED NOT NULL, level_no TINYINT UNSIGNED NOT NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 0,
 state VARCHAR(16) NOT NULL DEFAULT 'pending',
 title VARCHAR(200) NOT NULL,
 updated_at DATETIME NOT NULL,
 INDEX by_context(book,level_no,state)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->query("CREATE TABLE IF NOT EXISTS studio_revisions (
 dossier_id INT UNSIGNED NOT NULL, revision INT UNSIGNED NOT NULL,
 state VARCHAR(16) NOT NULL, payload MEDIUMTEXT NOT NULL, created_at DATETIME NOT NULL,
 PRIMARY KEY(dossier_id,revision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

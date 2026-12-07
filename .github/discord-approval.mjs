import { spawn, execFileSync } from "node:child_process";
import { mkdtemp, writeFile, rm, appendFile } from "node:fs/promises";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { randomBytes } from "node:crypto";

// Aucun paquet npm nécessaire : uniquement les modules de Node.
const required = (name) => {
  const value = process.env[name];
  if (!value?.trim()) {
    throw new Error(`Configuration manquante : ${name}`);
  }
  return value;
};

const repository = required("GITHUB_REPOSITORY");

if (
  ![
    "Celinedev1201/Runes-et-destin-front",
    "Celinedev1201/Runes-et-destin-back",
  ].includes(repository)
) {
  throw new Error("Dépôt non autorisé.");
}

const commit = required("GITHUB_SHA");

if (!/^[a-f0-9]{40}$/.test(commit)) {
  throw new Error("Commit invalide.");
}

const botToken = required("DISCORD_BOT_TOKEN");
const channelId = required("DISCORD_CHANNEL_ID");
const privateKey = required("HOSTINGER_SSH_KEY");

if (channelId !== "1578368840646271026") {
  throw new Error("Salon Discord incorrect.");
}

const mode = process.env.APPROVAL_MODE ?? "test";

if (!["test", "deployment"].includes(mode)) {
  throw new Error("Mode incorrect.");
}

const image = mode === "deployment" ? required("DEPLOYMENT_IMAGE") : null;

const imagePrefix = `ghcr.io/${repository.toLowerCase()}@sha256:`;

if (
  image &&
  (!image.startsWith(imagePrefix) ||
    !/^[a-f0-9]{64}$/.test(image.slice(imagePrefix.length)))
) {
  throw new Error("L’image ou son empreinte ne correspond pas au dépôt.");
}

const service = repository.endsWith("-front") ? "FRONT" : "BACK";
const requestId = randomBytes(16).toString("hex");
const createdAt = Math.floor(Date.now() / 1000);
const expiresAt = createdAt + 900;

const runUrl = `${required("GITHUB_SERVER_URL")}/${repository}/actions/runs/${required("GITHUB_RUN_ID")}`;

const content = [
  mode === "test"
    ? `🧪 TEST DES BOUTONS — ${service}`
    : `✅ ${service} : tests validés, analyses Trivy réussies et image publiée sur GHCR.`,
  ...(mode === "test" ? ["Ce test ne déploie aucun fichier."] : []),
  `Commit : ${commit}`,
  `Détails : ${runUrl}`,
  ...(image ? [`Image : ${image}`] : []),
  ...(mode === "deployment"
    ? ["Souhaites-tu déployer cette version sur Hostinger ?"]
    : []),
  "Seule Théoa peut répondre. La demande expire dans 15 minutes.",
].join("\n");

const buttons = (disabled) => [
  {
    type: 1,
    components: [
      {
        type: 2,
        style: 3,
        label: "Oui",
        custom_id: `runes:${requestId}:oui`,
        disabled,
      },
      {
        type: 2,
        style: 4,
        label: "Non",
        custom_id: `runes:${requestId}:non`,
        disabled,
      },
    ],
  },
];

async function discord(method, path, body) {
  const response = await fetch(`https://discord.com/api/v10${path}`, {
    method,
    headers: {
      Authorization: `Bot ${botToken}`,
      "Content-Type": "application/json",
    },
    body: JSON.stringify(body),
    signal: AbortSignal.timeout(15000),
  });

  const data = await response.json();

  if (!response.ok) {
    throw new Error(
      `Discord HTTP ${response.status} : ${data.message ?? "échec"}`,
    );
  }

  return data;
}

const shellQuote = (value) => `'${String(value).replaceAll("'", "'\\''")}'`;

let sshOptions;
const children = new Set();
let interrupted = false;

for (const signal of ["SIGINT", "SIGTERM"]) {
  process.once(signal, () => {
    interrupted = true;
    for (const child of children) {
      child.kill("SIGTERM");
    }
  });
}

function remotePhp(source, args, timeout = 30000) {
  return new Promise((resolve, reject) => {
    const command = ["/opt/alt/php85/usr/bin/php", "/dev/stdin", ...args]
      .map(shellQuote)
      .join(" ");

    const child = spawn(
      "ssh",
      [...sshOptions, "u847414992@147.93.93.186", command],
      { stdio: ["pipe", "pipe", "pipe"] },
    );

    children.add(child);

    let stdout = "";
    let stderr = "";

    const timer = setTimeout(() => child.kill("SIGTERM"), timeout);

    child.stdout.on("data", (data) => {
      stdout += data;
    });
    child.stderr.on("data", (data) => {
      stderr += data;
    });
    child.stdin.on("error", () => {});

    child.on("error", (error) => {
      clearTimeout(timer);
      children.delete(child);
      reject(error);
    });

    child.on("close", (code) => {
      clearTimeout(timer);
      children.delete(child);

      if (code !== 0 || interrupted) {
        reject(
          new Error(
            interrupted
              ? "Demande interrompue."
              : `SSH : ${stderr.trim() || "échec de la commande"}`,
          ),
        );
      } else {
        resolve(stdout.trim());
      }
    });

    child.stdin.end(source);
  });
}

let directory;
let messageId;
let decision;

try {
  directory = await mkdtemp(
    join(process.env.RUNNER_TEMP ?? tmpdir(), "runes-ssh-"),
  );

  const keyPath = join(directory, "cle");
  const hostsPath = join(directory, "known_hosts");

  await writeFile(keyPath, `${privateKey.trim()}\n`, { mode: 0o600 });

  const hostKey = execFileSync(
    "ssh-keyscan",
    ["-T", "10", "-p", "65002", "-t", "ed25519", "147.93.93.186"],
    {
      encoding: "utf8",
      timeout: 15000,
      stdio: ["ignore", "pipe", "pipe"],
    },
  );

  await writeFile(hostsPath, hostKey, { mode: 0o600 });

  const fingerprint = execFileSync(
    "ssh-keygen",
    ["-lf", hostsPath, "-E", "sha256"],
    { encoding: "utf8" },
  )
    .trim()
    .split(/\s+/)[1];

  if (fingerprint !== "SHA256:VLxLiquDmEZ2azteNcB636YJ3/rIx7LXlVFW7dGD1Sc") {
    throw new Error("L’empreinte du serveur Hostinger ne correspond pas.");
  }

  sshOptions = [
    "-i",
    keyPath,
    "-p",
    "65002",
    "-o",
    "BatchMode=yes",
    "-o",
    "IdentitiesOnly=yes",
    "-o",
    "StrictHostKeyChecking=yes",
    "-o",
    "HostKeyAlgorithms=ssh-ed25519",
    "-o",
    `UserKnownHostsFile=${hostsPath}`,
    "-o",
    "ConnectTimeout=15",
    "-o",
    "ServerAliveInterval=30",
    "-o",
    "ServerAliveCountMax=3",
  ];

  // Les boutons sont désactivés pendant l’enregistrement de la demande.
  const message = await discord("POST", `/channels/${channelId}/messages`, {
    content,
    components: buttons(true),
    allowed_mentions: { parse: [] },
  });

  messageId = message.id;

  if (!/^[0-9]{17,21}$/.test(messageId ?? "")) {
    throw new Error("Identifiant du message invalide.");
  }

  const state = {
    repository,
    commit,
    image,
    mode,
    content,
    message_id: messageId,
    created_at: createdAt,
    expires_at: expiresAt,
    decision: null,
  };

  await remotePhp(
    `<?php
    $directory = '/home/u847414992/.runes-cicd';

    if (!is_dir($directory) && !mkdir($directory, 0700, true)) exit(1);
    if (!chmod($directory, 0700)) exit(1);

    $data = base64_decode($argv[2], true);

    if ($data === false || !preg_match('/\\\\A[a-f0-9]{32}\\\\z/', $argv[1])) {
      exit(1);
    }

    umask(0077);
    $file = fopen($directory . '/' . $argv[1] . '.json', 'x');

    if ($file === false || fwrite($file, $data) !== strlen($data)) exit(1);

    fclose($file);
    echo 'ok';
  `,
    [requestId, Buffer.from(JSON.stringify(state)).toString("base64")],
  );

  await discord("PATCH", `/channels/${channelId}/messages/${messageId}`, {
    components: buttons(false),
    allowed_mentions: { parse: [] },
  });

  console.log(
    `Demande ${service} envoyée. Attente du Oui / Non pendant 15 minutes.`,
  );

  // Une connexion SSH reste ouverte pour attendre la décision.
  const response = JSON.parse(
    await remotePhp(
      `<?php
    $path = '/home/u847414992/.runes-cicd/' . $argv[1] . '.json';

    while (true) {
      $file = fopen($path, 'r');
      if ($file === false) exit(1);

      if (!flock($file, LOCK_SH | LOCK_NB)) {
        fclose($file);
        usleep(200000);
        continue;
      }

      $state = json_decode(stream_get_contents($file), true);
      fclose($file);

      if (!is_array($state) || !is_int($state['expires_at'] ?? null)) {
        exit(1);
      }

      if (($state['decision'] ?? null) !== null) {
        echo json_encode($state);
        exit;
      }

      if (time() >= $state['expires_at']) {
        $state['decision'] = 'expire';
        echo json_encode($state);
        exit;
      }

      sleep(2);
    }
  `,
      [requestId],
      960000,
    ),
  );

  if (
    response.repository !== repository ||
    response.commit !== commit ||
    response.image !== image ||
    response.mode !== mode ||
    response.message_id !== messageId ||
    response.expires_at !== expiresAt
  ) {
    throw new Error("La décision ne correspond pas à la version demandée.");
  }

  if (!["oui", "non", "expire"].includes(response.decision)) {
    throw new Error("Décision invalide.");
  }

  if (
    response.decision !== "expire" &&
    (response.decided_by !== "1007385052193230978" ||
      !Number.isInteger(response.decided_at) ||
      response.decided_at >= expiresAt ||
      response.decided_at < createdAt - 300)
  ) {
    throw new Error("Auteur ou date de décision invalide.");
  }

  decision = response.decision;

  if (process.env.GITHUB_OUTPUT) {
    await appendFile(process.env.GITHUB_OUTPUT, `decision=${decision}\n`);
  }

  if (process.env.GITHUB_STEP_SUMMARY) {
    await appendFile(
      process.env.GITHUB_STEP_SUMMARY,
      `${mode === "test" ? "Test des boutons" : "Décision de déploiement"} ${service} : **${decision.toUpperCase()}**.\n`,
    );
  }

  console.log(
    `Réponse enregistrée : ${decision.toUpperCase()}.` +
      (mode === "test" ? " Aucun déploiement dans ce test." : ""),
  );
} catch (error) {
  console.error(error.message);
  process.exitCode = 1;
} finally {
  if (messageId && !["oui", "non"].includes(decision)) {
    try {
      await discord("PATCH", `/channels/${channelId}/messages/${messageId}`, {
        content: `${content}\n\n${decision === "expire" ? "⌛ Demande expirée." : "⚠️ Demande interrompue."} Aucun déploiement autorisé.`,
        components: buttons(true),
        allowed_mentions: { parse: [] },
      });
    } catch (error) {
      console.error(`Impossible de désactiver le message : ${error.message}`);
    }
  }

  if (directory) {
    await rm(directory, { recursive: true, force: true });
  }
}

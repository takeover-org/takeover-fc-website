/**
 * Every piece of content the site shows, read from the club's admin panel.
 *
 * Each read is tagged (players, articles, pages…). When someone saves in the
 * panel, the backend calls /api/revalidate with that tag and only the pages
 * built from it are rebuilt; otherwise pages refresh at most hourly.
 *
 * When NEXT_PUBLIC_API_URL is not set (local development without the
 * backend), the built-in files in src/content are used instead, adapted to
 * the same shapes, so every page renders identically either way.
 */
import * as clubContent from "@/content/club";
import * as mediaContent from "@/content/media";
import * as partnersContent from "@/content/partners";
import { albums as staticAlbums, videos as staticVideos } from "@/content/media";
import { matches as staticMatches } from "@/content/matches";
import { articles as staticArticles } from "@/content/news";
import { partners as staticPartners } from "@/content/partners";
import { players as staticPlayers, staff as staticStaff } from "@/content/people";
import { contact as staticContact, socials as staticSocials } from "@/content/site";
import { teams as staticTeams } from "@/content/teams";
import type {
  Article,
  GalleryAlbum,
  Match,
  Partner,
  Player,
  StaffMember,
  Team,
  VideoItem,
} from "@/lib/types";

const API = process.env.NEXT_PUBLIC_API_URL?.replace(/\/$/, "");

/** Longest a page goes without checking for changes, as a safety net. */
const REVALIDATE_SECONDS = 3600;

export type CacheTag =
  | "players"
  | "teams"
  | "fixtures"
  | "articles"
  | "staff"
  | "partners"
  | "albums"
  | "videos"
  | "settings"
  | "pages";

async function fromApi<T>(path: string, tag: CacheTag, fallback: () => T): Promise<T> {
  if (!API) return fallback();

  const res = await fetch(`${API}${path}`, {
    headers: { Accept: "application/json" },
    next: { tags: [tag], revalidate: REVALIDATE_SECONDS },
  });

  if (!res.ok) {
    // Throwing keeps the last good page: Next.js serves the cached version
    // and retries, rather than publishing an empty one.
    throw new Error(`Content API ${path} answered ${res.status}`);
  }

  return (await res.json()) as T;
}

/* ------------------------------------------------------------------ *
 * Rich text
 * ------------------------------------------------------------------ */

const escapeHtml = (text: string) =>
  text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");

/** The built-in paragraph lists, as the HTML the panel's editor produces. */
export function paragraphsToHtml(paragraphs: string[] | string | undefined): string | null {
  const list = (Array.isArray(paragraphs) ? paragraphs : paragraphs ? [paragraphs] : [])
    .map((p) => p.trim())
    .filter(Boolean);
  if (list.length === 0) return null;
  return list
    .map((p) => (p.startsWith("## ") ? `<h2>${escapeHtml(p.slice(3))}</h2>` : `<p>${escapeHtml(p)}</p>`))
    .join("");
}

/** Plain-text paragraphs from editor HTML, for excerpts and meta descriptions. */
export function htmlParagraphs(html: string | null | undefined): string[] {
  if (!html) return [];
  return Array.from(html.matchAll(/<p[^>]*>([\s\S]*?)<\/p>/g))
    .map((m) =>
      m[1]
        .replace(/<[^>]+>/g, "")
        .replace(/&nbsp;/g, " ")
        .replace(/&amp;/g, "&")
        .replace(/&lt;/g, "<")
        .replace(/&gt;/g, ">")
        .replace(/&quot;/g, '"')
        .replace(/&#0?39;/g, "'")
        .trim(),
    )
    .filter(Boolean);
}

/* ------------------------------------------------------------------ *
 * Records
 * ------------------------------------------------------------------ */

export const getPlayers = () =>
  fromApi<Player[]>("/players", "players", () =>
    staticPlayers.map(({ bio, ...p }) => ({ ...p, bioHtml: paragraphsToHtml(bio) })),
  );

export async function getPlayer(slug: string): Promise<Player | undefined> {
  return (await getPlayers()).find((p) => p.slug === slug);
}

export const getStaff = () =>
  fromApi<StaffMember[]>("/staff", "staff", () =>
    staticStaff.map(({ bio, ...s }) => ({ ...s, bioHtml: paragraphsToHtml(bio) })),
  );

export const getTeams = () =>
  fromApi<Team[]>("/teams", "teams", () =>
    staticTeams.map(({ description, ...t }) => ({ ...t, descriptionHtml: paragraphsToHtml(description) })),
  );

export async function getTeam(id: string): Promise<Team | undefined> {
  return (await getTeams()).find((t) => t.id === id);
}

export const getMatches = () =>
  fromApi<Match[]>("/fixtures", "fixtures", () =>
    staticMatches.map(({ report, ...m }) => {
      const team = staticTeams.find((t) => t.id === m.team);
      return { ...m, teamName: team?.name, teamShortName: team?.shortName, reportHtml: paragraphsToHtml(report) };
    }),
  );

export async function getMatch(slug: string): Promise<Match | undefined> {
  return (await getMatches()).find((m) => m.slug === slug);
}

export const getArticles = async (): Promise<Article[]> => {
  const list = await fromApi<Article[]>("/articles", "articles", () =>
    staticArticles.map(({ body, ...a }) => ({
      ...a,
      bodyHtml: paragraphsToHtml(body),
      readingTime: Math.max(1, Math.round(body.join(" ").split(/\s+/).length / 200)),
    })),
  );
  return [...list].sort((a, b) => new Date(b.date).getTime() - new Date(a.date).getTime());
};

export async function getArticle(slug: string): Promise<Article | undefined> {
  return (await getArticles()).find((a) => a.slug === slug);
}

export const getPartners = () => fromApi<Partner[]>("/partners", "partners", () => staticPartners);
export const getAlbums = () => fromApi<GalleryAlbum[]>("/albums", "albums", () => staticAlbums);
export const getVideos = () => fromApi<VideoItem[]>("/videos", "videos", () => staticVideos);

/* ------------------------------------------------------------------ *
 * Site settings (Administration → Site settings)
 * ------------------------------------------------------------------ */

export type Contact = { [K in keyof typeof staticContact]: string } & { whatsapp?: string };
export type Social = { label: string; handle: string; href: string };
export type ClubStat = { value: number; label: string; format?: string; suffix?: string };

export interface Settings {
  contact: Contact;
  socials: Social[];
  clubStats: ClubStat[];
}

export async function getSettings(): Promise<Settings> {
  const raw = await fromApi<{ contact?: Contact; socials?: Social[]; club_stats?: ClubStat[] }>(
    "/settings",
    "settings",
    () => ({ contact: staticContact, socials: [...staticSocials], club_stats: [...clubContent.clubStats] }),
  );
  return {
    contact: { ...staticContact, ...raw.contact },
    socials: raw.socials ?? [],
    clubStats: raw.club_stats ?? [],
  };
}

/* ------------------------------------------------------------------ *
 * Website pages (The Club → Website pages)
 * ------------------------------------------------------------------ */

const blocks = { ...clubContent, ...mediaContent, ...partnersContent };
type Blocks = typeof blocks;

/** Mirrors App\Support\PageContent::PAGES in the backend. */
const PAGE_BLOCKS = {
  home: ["whoWeAre", "impactPillars"],
  club: [
    "mission",
    "vision",
    "aboutTheClub",
    "creativityStatement",
    "values",
    "timeline",
    "brandStory",
    "takeoverLanguage",
    "communities",
  ],
  community: ["communityIntro", "impactAreas"],
  academy: ["academySections"],
  "girls-football": ["girlsFootball"],
  partners: ["partnershipAreas", "collaborations", "partnershipProcess"],
  "partner-with-us": ["whyPartner", "partnershipSupports"],
  support: ["supportOptions"],
  join: ["joinOptions"],
  gallery: ["plannedAlbums"],
  videos: ["videoCategories"],
  media: ["mediaFacts", "mediaAssets", "brandGuidelines"],
} as const satisfies Record<string, readonly (keyof Blocks)[]>;

export type PageSlug = keyof typeof PAGE_BLOCKS;
export type PageContent<S extends PageSlug> = { [K in (typeof PAGE_BLOCKS)[S][number]]: Blocks[K] };

export function getPage<S extends PageSlug>(slug: S): Promise<PageContent<S>> {
  return fromApi<PageContent<S>>(`/pages/${slug}`, "pages", () =>
    Object.fromEntries(PAGE_BLOCKS[slug].map((key) => [key, blocks[key]])) as PageContent<S>,
  );
}

/* ------------------------------------------------------------------ *
 * Derived views (pure: they take the lists above)
 * ------------------------------------------------------------------ */

const byKickoffAsc = (a: Match, b: Match) => new Date(a.kickoff).getTime() - new Date(b.kickoff).getTime();
const byKickoffDesc = (a: Match, b: Match) => new Date(b.kickoff).getTime() - new Date(a.kickoff).getTime();

export function upcomingMatches(matches: Match[], now: Date = new Date()): Match[] {
  return matches.filter((m) => m.status === "scheduled" && new Date(m.kickoff) >= now).sort(byKickoffAsc);
}

export function results(matches: Match[]): Match[] {
  return matches.filter((m) => m.status === "played").sort(byKickoffDesc);
}

/** The next fixture across all squads, or null when nothing is scheduled. */
export function nextMatch(matches: Match[], now: Date = new Date()): Match | null {
  return upcomingMatches(matches, now)[0] ?? null;
}

export function goalsFor(matches: Match[], playerName: string): number {
  return results(matches)
    .flatMap((m) => m.events ?? [])
    .filter((e) => e.type === "goal" && e.team === "takeover" && e.player === playerName).length;
}

export function clubRecord(matches: Match[]) {
  const played = results(matches);
  return {
    played: played.length,
    won: played.filter((m) => (m.score?.takeover ?? 0) > (m.score?.opponent ?? 0)).length,
    drawn: played.filter((m) => m.score && m.score.takeover === m.score.opponent).length,
    lost: played.filter((m) => (m.score?.takeover ?? 0) < (m.score?.opponent ?? 0)).length,
    goalsFor: played.reduce((sum, m) => sum + (m.score?.takeover ?? 0), 0),
    goalsAgainst: played.reduce((sum, m) => sum + (m.score?.opponent ?? 0), 0),
  };
}

export function relatedArticles(articles: Article[], slug: string, count = 3): Article[] {
  const current = articles.find((a) => a.slug === slug);
  if (!current) return articles.slice(0, count);
  return articles
    .filter((a) => a.slug !== slug)
    .map((a) => ({
      article: a,
      score: (a.category === current.category ? 2 : 0) + a.tags.filter((t) => current.tags.includes(t)).length,
    }))
    .sort((a, b) => b.score - a.score)
    .slice(0, count)
    .map((s) => s.article);
}

export function activeCategories(articles: Article[]): string[] {
  return Array.from(new Set(articles.map((a) => a.category)));
}

/**
 * Record counts shared with the shell. A key is only present when the user
 * is allowed to see that count.
 */
export type DashboardCounters = {
    patients?: number;
    orders?: number;
    team?: number;
};

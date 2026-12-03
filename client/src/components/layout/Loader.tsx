import { LogoLoader } from "@/components/layout/LogoLoader";
import { cn } from "@/utils/cn";

interface Props {
    size?: "sm" | "md" | "lg";
    fullScreen?: boolean;
}

export const Loader = ({ size = "md", fullScreen = false }: Props) => (
    <div className={cn("flex w-full items-center justify-center", fullScreen ? "min-h-[60dvh]" : "py-10")}>
        <LogoLoader size={size} />
    </div>
);
